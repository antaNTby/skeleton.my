<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use App\Utils\Schema\RelationManager;
use App\Utils\Schema\SchemaManager;
use App\Utils\Schema\TableSchema;
use Flight;
use Smarty\Smarty;
use Throwable;

/*
### 2. Что улучшилось в новом `SmartyControl`

1. **Изоляция переменных (`$this->smarty->createData()`)**:
   В старом варианте при рендере нескольких контролов подряд через один экземпляр `$this->smarty` переменные внутри `{foreach $params as $key => $value}{assign var=$key value=$value}{/foreach}` протекали в глобальную область видимости Smarty (например, `$readonly` или `$options` от первого поля могли случайно остаться у второго, если во втором они `null`). `createData()` полностью изолирует каждый контрол.
2. **Полная совместимость с вашими шаблонами `smarty_controls/*.tpl.html`**:
   В шаблон по-прежнему передаётся массив `$params` со всеми вашими ключами (`controlName`, `current_value`, `index`, `options`, `group_index`, `indeterminate`, `inline`, `label`, `positive_only`, `readonly`, `disabled`, `reverse`, `string_format`, `text_align`), поэтому ваши существующие файлы `input_unp.tpl.html`, `input_text.tpl.html`, `radio.tpl.html`, `switch.tpl.html` продолжат работать без единой правки.
3. **Автоматическая сборка всей формы в 1 строку (`SmartyControl::forTable`)**:
   В контроллере (например, в `MySubModelController::create()` или `edit()`) теперь достаточно написать:
   ```php
   $controls = SmartyControl::forTable($this->tableName, $item ?? []);
   $this->_render('form', ['controls' => $controls]);

*/

class SmartyControl
{
    public const DEFAULT_TYPE    = 'input_text';
    public const ERROR_TEMPLATE  = 'errorSmartyControlTemplate.tpl.html';
    public const NAME_SEPARATOR  = '__';
    public const TEMPLATE_FOLDER = 'smarty_controls';

    public string $controlName = '';
    public mixed $currentValue = null;
    public mixed $index        = null;
    public string $name        = '';
    public bool $disabled      = false;
    public bool $readonly      = false;
    public array $options      = [];

    private Smarty $smarty;
    private string $type;
    private string $template;
    private string $templateDir;

    /** Карта доступных шаблонов контролов */
    private array $availableTemplates = [
        'checkbox'       => 'checkbox.tpl.html',
        'hidden'         => 'hidden.tpl.html',
        'input_date'     => 'input_date.tpl.html',
        'input_datetime' => 'input_datetime.tpl.html',
        'input_number'   => 'input_number.tpl.html',
        'input_text'     => 'input_text.tpl.html',
        'input_unp'      => 'input_unp.tpl.html',
        'radio'          => 'radio.tpl.html',
        'select'         => 'select.tpl.html',
        'select_search'  => 'select_search.tpl.html',
        'switch'         => 'switch.tpl.html',
        'textarea'       => 'textarea.tpl.html',
    ];

    /** Базовые параметры, передаваемые в $params шаблона Smarty */
    private array $defaultRules = [
        'controlType'   => self::DEFAULT_TYPE,
        'controlName'   => '',
        'index'         => null,
        'name'          => null,
        'current_value' => null,
        'options'       => [],
        'group_index'   => null,
        'indeterminate' => null,
        'inline'        => null,
        'label'         => null,
        'positive_only' => null,
        'readonly'      => null,
        'disabled'      => null,
        'reverse'       => null,
        'string_format' => null,
        'text_align'    => 'text-start',
        'placeholder'   => '',
        'hint'          => '',
        'required'      => false,
    ];

    public function __construct(
        array   $config = [],
        ?Smarty $smarty = null,
        ?string $type = null
    ) {
        $this->smarty = $smarty ?? Flight::make( Smarty::class );

        $merged = array_merge( $this->defaultRules, $config );

        $this->type         = $type ?? (string) ( $merged['controlType'] ?: self::DEFAULT_TYPE );
        $this->controlName  = (string) ( $merged['controlName'] ?? '' );
        $this->index        = $merged['index'] ?? null;
        $this->currentValue = $merged['current_value'] ?? null;
        $this->options      = (array) ( $merged['options'] ?? [] );
        $this->disabled     = (bool) ( $merged['disabled'] ?? false );
        $this->readonly     = (bool) ( $merged['readonly'] ?? false );

        $this->name = (string) (
            $merged['name'] ?? ( $this->controlName !== '' ? $this->type . self::NAME_SEPARATOR . $this->controlName : '' )
        );

        $merged['controlType']   = $this->type;
        $merged['controlName']   = $this->controlName;
        $merged['name']          = $this->name;
        $merged['current_value'] = $this->currentValue;
        $merged['options']       = $this->options;

        $this->defaultRules = $merged;

        $baseTemplateDir   = rtrim( (string) $this->smarty->getTemplateDir( 0 ), '/\\' );
        $this->templateDir = $baseTemplateDir . DIRECTORY_SEPARATOR . self::TEMPLATE_FOLDER;

        $tplFile        = $this->availableTemplates[$this->type] ?? self::ERROR_TEMPLATE;
        $this->template = $this->templateDir . DIRECTORY_SEPARATOR . $tplFile;
    }

    /**
     * Фабричный метод: создать готовый контрол для конкретного поля таблицы на основе TableSchema и RelationManager
     */
    public static function fromSchemaField(
        TableSchema      $schema,
        string           $fieldName,
        mixed            $value = null,
        ?RelationManager $relationManager = null,
        array            $overrides = [],
        ?Smarty          $smarty = null
    ): self {
        $relationManager ??= Flight::make( RelationManager::class );

        $phpType = $schema->fieldTypes[$fieldName] ?? 'string';
        $sqlType = strtolower( $schema->sqlTypes[$fieldName] ?? '' );
        $comment = $schema->comments[$fieldName] ?? '';
        $default = $schema->defaults[$fieldName] ?? null;

        // Если значение не передано (создание новой записи), берём Default Value из схемы БД
        $resolvedValue = $value ?? $default;

        $detectedType = self::DEFAULT_TYPE;
        $options      = [];
        $textAlign    = 'text-start';
        $positiveOnly = null;

        // 1. Проверяем, является ли поле первичным ключом
        if ( $fieldName === $schema->primaryKey ) {
            $detectedType = 'hidden';
        }
        // 2. Проверяем наличие связи belongsTo (внешний ключ или *_id)
/*        elseif ( ( $relation = $relationManager->findByForeignKey( $schema->tableName, $fieldName ) ) !== null ) {
            $options      = self::fetchRelationSelectOptions( $relation );
            $detectedType = count( $options ) > 8 ? 'select_search' : 'select';
        }*/
// В SmartyControl::fromSchemaField():
// 2. Проверяем наличие связи belongsTo (внешний ключ или *_id)
        elseif ( ( $relation = $relationManager->findByForeignKey( $schema->tableName, $fieldName ) ) !== null ) {
            $options      = (array) ( $overrides['options'] ?? [] );
            $detectedType = count( $options ) > 8 ? 'select_search' : 'select';
        }

        // 3. Проверяем тип ENUM('val1','val2',...)
        elseif ( str_starts_with( $sqlType, 'enum(' ) ) {
            $detectedType = 'select';
            $options      = !empty( $overrides['options'] )
            ? (array) $overrides['options']
            : self::parseEnumOptions( $schema->sqlTypes[$fieldName] ?? '' );
            unset( $overrides['options'] );
        }

        // 4. Спец-правило по имени поля (например, УНП)
        elseif ( $fieldName === 'unp' || str_ends_with( $fieldName, '_unp' ) ) {
            $detectedType = 'input_unp';
            $textAlign    = 'text-center';
        }
        // 5. Маппинг по PHP / SQL типам
        else {
            switch ( $phpType ) {
                case 'bool':
                    $detectedType = 'switch';
                    break;

                case 'int':
                case 'float':
                    $detectedType = 'input_number';
                    $textAlign    = 'text-end';
                    $positiveOnly = str_contains( $sqlType, 'unsigned' ) ? true : null;
                    break;

                case 'json':
                    $detectedType = 'textarea';
                    if ( is_array( $resolvedValue ) ) {
                        $resolvedValue = json_encode( $resolvedValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
                    }
                    break;

                default:
                    if ( str_contains( $sqlType, 'text' ) ) {
                        $detectedType = 'textarea';
                    } elseif ( $sqlType === 'date' ) {
                        $detectedType = 'input_date';
                    } elseif ( str_contains( $sqlType, 'datetime' ) || str_contains( $sqlType, 'timestamp' ) ) {
                        $detectedType = 'input_datetime';
                    } else {
                        $detectedType = 'input_text';
                    }
                    break;
            }
        }

        $config = array_merge( [
            'controlType'   => $detectedType,
            'controlName'   => $fieldName,
            'name'          => $fieldName, // чистое имя поля для удобного маппинга в $_POST
            'current_value' => $resolvedValue,
            'label'         => $comment !== '' ? $comment : $fieldName,
            'hint'          => $comment,
            'options'       => $options,
            'text_align'    => $textAlign,
            'positive_only' => $positiveOnly,
        ], $overrides );

        return new self( $config, $smarty, $config['controlType'] );
    }

    /**
     * Сгенерировать массив контролов для всех редактируемых полей таблицы сразу
     *
     * @return array<string, self>
     *
     *
     *
     *
     * Если в какой-то конкретной форме вам понадобится отфильтровать список вариантов для одного поля
     *  (например, в seller_id показывать только «наши» компании),
     * вы просто передадите их через $fieldOverrides — и оператор ??=
     * не станет перезаписывать ваш кастомный список общим справочником
     *
     *
    $controls = SmartyControl::forTable(
    tableName: $this->tableName,
    rowData: $record ?? [],
    selectOptions: $selectOptions,
    fieldOverrides: [
    'seller_id' => [
    'options' => [1 => 'Наша компания А', 2 => 'Наша компания Б'],
    ],
    ]
    );

     */

    public static function forTable(

        string         $tableName,
        array | object $rowData = [],
        array          $selectOptions = [],
        ## <-- Списки [id => name] из $subModel->getSelectOptions()
        array            $fieldOverrides = [],
        ?SchemaManager   $schemaManager = null,
        ?RelationManager $relationManager = null,
        ?Smarty          $smarty = null

    ): array {
        $schemaManager ??= Flight::make( SchemaManager::class );
        $relationManager ??= Flight::make( RelationManager::class );

        $schema   = $schemaManager->get( $tableName );
        $controls = [];
        $dataArr  = is_object( $rowData )
        ? ( method_exists( $rowData, 'getData' ) ? $rowData->getData() : get_object_vars( $rowData ) )
        : $rowData;

        $autoTimestamps = ['created_at', 'updated_at', 'deleted_at'];

        foreach ( $schema->fields as $field ) {
            if ( in_array( $field, $autoTimestamps, true ) && !isset( $fieldOverrides[$field] ) ) {
                continue;
            }

            $val       = $dataArr[$field] ?? null;
            $overrides = $fieldOverrides[$field] ?? [];

            // Если для этого поля не передали options вручную — берём их из $selectOptions (если есть)
// Было:
//$overrides['options'] ??= $selectOptions[$field] ?? [];

// Стало (добавляем ключ только если для этого поля реально есть справочник из БД):
            if ( !isset( $overrides['options'] ) && isset( $selectOptions[$field] ) ) {
                $overrides['options'] = $selectOptions[$field];
            }

            $controls[$field] = self::fromSchemaField(
                schema: $schema,
                fieldName: $field,
                value: $val,
                relationManager: $relationManager,
                overrides: $overrides,
                smarty: $smarty
            );
        }

        return $controls;
    }

    /**
     * Отрендерить контрол в HTML-строку
     */
    public function render( array $extraParams = [] ): string
    {
        $params = array_merge( $this->defaultRules, $extraParams );

        if ( !is_file( $this->template ) ) {
            $fallback                = $this->templateDir . DIRECTORY_SEPARATOR . self::ERROR_TEMPLATE;
            $params['error_message'] = "Шаблон контрола не найден: {$this->template}";
            $tplToRender             = is_file( $fallback ) ? $fallback : null;

            if ( $tplToRender === null ) {
                return "<div class=\"alert alert-danger py-1 small\">{$params['error_message']}</div>";
            }
        } else {
            $tplToRender = $this->template;
        }
        try {
// Используем изолированный объект данных Smarty, чтобы переменные одного контрола не затирали соседние
            $data = $this->smarty->createData( $this->smarty );
            $data->assign( 'params', $params );

            return $this->smarty->fetch( $tplToRender, $data );
        } catch ( Throwable $e ) {
            return "<div class=\"alert alert - danger py - 1 small\">Ошибка рендера контрола [{$this->controlName}]: {$e->getMessage()}</div>";
        }
    }
    public function __toString(): string
    {
        return $this->render();
    }
/**
 * Извлекает варианты ['value' => 'value'] из SQL-определения ENUM('a','b')
 *
 * @return array<string, string>
 */
    private static function parseEnumOptions( string $sqlType ): array
    {
        if ( !preg_match( "/^enum\((.*)\)$/i", $sqlType, $matches ) ) {
            return [];
        }

        $values  = str_getcsv( $matches[1], ',', "'", '' );
        $options = [];

        foreach ( $values as $val ) {
            if ( $val !== null && $val !== '' ) {
                $clean           = str_replace( "''", "'", $val );
                $options[$clean] = $clean;
            }
        }

        return $options;
    }

    public function getType(): string
    {
        return $this->type;
    }

/**
 * Сгенерировать массив контролов для панели фильтров на основе $schema->filterFields
 *
 * @return array<string, self>
 */
    public static function forFilters(
        TableSchema      $schema,
        array            $activeFilters = [],
        array            $selectOptions = [],
        ?RelationManager $relationManager = null,
        ?Smarty          $smarty = null
    ): array {
        $relationManager ??= Flight::make( RelationManager::class );
        $controls = [];

        foreach ( $schema->filterFields as $field ) {
            $currentVal = $activeFilters[$field] ?? null;
            $phpType    = $schema->fieldTypes[$field] ?? 'string';
            $label      = ( $schema->comments[$field] ?? '' ) !== '' ? $schema->comments[$field] : $field;

            $overrides = [
                'name' => "filter[{$field}]",
                'current_value' => $currentVal,
                'label'         => $label,
                'hint'          => '',
                'required'      => false,
                'options'       => $selectOptions[$field] ?? [],
            ];

            if ( $field === $schema->primaryKey ) {
                $overrides['controlType'] = 'input_number';
            }
            if ( $phpType === 'bool' ) {
                $overrides['controlType'] = 'select';
                $overrides['options']     = ['1' => 'Да', '0' => 'Нет'];
            }

            $controls[$field] = self::fromSchemaField(
                schema: $schema,
                fieldName: $field,
                value: $currentVal,
                relationManager: $relationManager,
                overrides: $overrides,
                smarty: $smarty
            );
        }

        return $controls;
    }

}
