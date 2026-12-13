<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use App\Utils\Schema\Traits\ControlsDetectorTrait;
use App\Utils\Schema\Traits\ControlsStorageTrait;
use Smarty\Smarty;

class ControlsManager
{
    use ControlsStorageTrait;
    use ControlsDetectorTrait;

    /**
     * Справочник всех доступных типов контролов с описанием (для UI-настройки полей)
     *
     * @var array<string, array{label: string, description: string, supportsOptions: bool}>
     */

    public const AVAILABLE_CONTROLS = [
        'hidden'          => [
            'label'           => 'hidden - скрытое поле',
            'description'     => 'Невидимое поле формы (обычно для первичного ключа id)',
            'supportsOptions' => false,
        ],
        'input_plaintext' => [
            'label'           => 'input_plaintext -  поле',
            'description'     => 'Нередактируюмое поле формы (обычно для первичного ключа id)',
            'supportsOptions' => false,
        ],
        'badge'           => [
            'label'           => 'Бейдж только для чтения (badge)',
            'description'     => 'Нередактируемый бейдж со значением и скрытым input',
            'supportsOptions' => false,
        ],
        'input_text'      => [
            'label'           => 'input_text - строка текста',
            'description'     => 'Стандартное однострочное текстовое поле',
            'supportsOptions' => false,
        ],
        'input_datalist'  => [
            'label'           => 'input_datalist - строка со списком значений',
            'description'     => 'Однострочное текстовое поле со списком значений',
            'supportsOptions' => true,
        ],
        'textarea'        => [
            'label'           => 'textarea - многострочный текст',
            'description'     => 'Текстовая область для длинных описаний, примечаний и JSON',
            'supportsOptions' => false,
        ],
        'input_number'    => [
            'label'           => 'input_number - число',
            'description'     => 'Числовое поле для целых чисел и сумм с плавающей точкой',
            'supportsOptions' => false,
        ],
        'input_email'     => [
            'label'           => 'input_email - email',
            'description'     => 'Поле ввода электронной почты с браузерной валидацией',
            'supportsOptions' => false,
        ],
        'input_unp'       => [
            'label'           => 'input_unp - УНП РБ',
            'description'     => 'Маскированное поле для 9-значного УНП формата 000 000 000',
            'supportsOptions' => false,
        ],
        'input_date'      => [
            'label'           => 'input_date - дата',
            'description'     => 'Выбор календарной даты (YYYY-MM-DD)',
            'supportsOptions' => false,
        ],
        'input_datetime'  => [
            'label'           => 'input_datetime - дата и время',
            'description'     => 'Поле выбора даты и времени (datetime-local)',
            'supportsOptions' => false,
        ],
        'switch'          => [
            'label'           => 'switch - переключатель',
            'description'     => 'Булевый тумблер Да / Нет (tinyint(1))',
            'supportsOptions' => false,
        ],
        'select'          => [
            'label'           => 'select - выпадающий список',
            'description'     => 'Классический селект для ENUM и небольших справочников',
            'supportsOptions' => true,
        ],
        'select_search'   => [
            'label'           => 'select_search - список с поиском',
            'description'     => 'Выпадающий список с живым поиском для больших таблиц связей',
            'supportsOptions' => true,
        ],
    ];

    /** @var array<string, array<string, string>>|null Кэш назначенных контролов [table => [field => controlType]] */
    protected ?array $controlsMap = null;

    public function __construct(
        protected readonly SchemaManager   $schemaManager,
        protected readonly RelationManager $relationManager,
        protected readonly Smarty          $smarty,
        protected readonly string          $cacheDir = CONFIG_DIR . DIRECTORY_SEPARATOR . 'Schema',
        protected readonly bool            $autoSync = true,
    ) {
    }

    /**
     * Каталог всех доступных типов контролов (для выпадающих списков в UI)
     */
    public function getCatalog(): array
    {
        return self::AVAILABLE_CONTROLS;
    }

    /**
     * Первоначальный анализ и пересканирование всех таблиц из SchemaManager и RelationManager
     */
    public function syncAll( bool $preserveCustom = true ): array
    {
        $existing = $preserveCustom ? ( $this->loadControlsFromCache() ?? [] ) : [];
        $newMap   = [];

        foreach ( $this->schemaManager->all() as $tableName => $schema ) {
            foreach ( $schema->fields as $field ) {
                if ( $preserveCustom && isset( $existing[$tableName][$field] ) ) {
                    $newMap[$tableName][$field] = $existing[$tableName][$field];
                } else {
                    $newMap[$tableName][$field] = $this->detectControlType( $schema, $field );
                }
            }
        }

        $this->controlsMap = $newMap;
        $this->saveControlsToCache();

        return $this->controlsMap;
    }

    /**
     * Сбросить настройки контролов для одной таблицы и пересчитать их автоматически
     */
    public function resetTable( string $tableName ): array
    {
        $this->ensureLoaded();

        $schema = $this->schemaManager->get( $tableName );
        $fresh  = [];

        foreach ( $schema->fields as $field ) {
            $fresh[$field] = $this->detectControlType( $schema, $field );
        }

        $this->controlsMap[$tableName] = $fresh;
        $this->saveControlsToCache();

        return $fresh;
    }

    /**
     * Полный сброс всех ручных настроек и пересканирование всех таблиц с нуля
     */
    public function resetAll(): array
    {
        return $this->syncAll( preserveCustom: false );
    }

    /**
     * Собрать набор контролов для формы создания / редактирования таблицы
     *
     * @return array<string, SmartyControl>
     */
    public function buildForTable(
        string         $tableName,
        array | object $rowData = [],
        array          $selectOptions = [],
        array          $fieldOverrides = []
    ): array {
        $schema   = $this->schemaManager->get( $tableName );
        $controls = [];

        $dataArr = is_object( $rowData )
        ? ( method_exists( $rowData, 'getData' ) ? $rowData->getData() : get_object_vars( $rowData ) )
        : $rowData;

        $autoTimestamps = ['created_at', 'updated_at', 'deleted_at'];

        foreach ( $schema->fields as $field ) {
            if ( in_array( $field, $autoTimestamps, true ) && !isset( $fieldOverrides[$field] ) ) {
                continue;
            }

            $val       = $dataArr[$field] ?? null;
            $overrides = $fieldOverrides[$field] ?? [];

            if ( !isset( $overrides['options'] ) && isset( $selectOptions[$field] ) ) {
                $overrides['options'] = $selectOptions[$field];
            }

            $controls[$field] = $this->createForField( $schema, $field, $val, $overrides );
        }

        return $controls;
    }

    /**
     * Собрать набор контролов для панели фильтров таблицы
     *
     * @return array<string, SmartyControl>
     */
    public function buildForFilters(
        TableSchema $schema,
        array       $activeFilters = [],
        array       $selectOptions = []
    ): array {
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
            ];

            if ( isset( $selectOptions[$field] ) ) {
                $overrides['options'] = $selectOptions[$field];
            }

            if ( $field === $schema->primaryKey ) {
                $overrides['controlType'] = 'input_number';
            } elseif ( $phpType === 'bool' ) {
                $overrides['controlType'] = 'select';
                $overrides['options']     = ['1' => 'Да', '0' => 'Нет'];
            }

            $controls[$field] = $this->createForField( $schema, $field, $currentVal, $overrides );
        }

        return $controls;
    }

    /**
     * Создать настроенный экземпляр SmartyControl для конкретного поля схемы
     */
    public function createForField(
        TableSchema $schema,
        string      $fieldName,
        mixed       $value = null,
        array       $overrides = []
    ): SmartyControl {
        $phpType  = $schema->fieldTypes[$fieldName] ?? 'string';
        $sqlType  = strtolower( $schema->sqlTypes[$fieldName] ?? '' );
        $comment  = $schema->comments[$fieldName] ?? '';
        $required = in_array( $fieldName, $schema->requiredFields, true );

        [$label, $hint] = $this->splitLabelAndHint( $comment, $fieldName );

        // Приоритет: явный override -> сохранённый/автоопределённый тип из кэша
        $detectedType = $overrides['controlType'] ?? $this->getControlType( $schema->tableName, $fieldName );

        $options = $this->resolveOptions( $schema, $fieldName, $sqlType, $detectedType, $overrides );

        // Если для select передали больше 8 вариантов из БД и тип не зафиксирован жёстко — переключаем на select_search
        if ( $detectedType === 'select' && !isset( $overrides['controlType'] ) && count( $options ) > 8 ) {
            $detectedType = 'select_search';
        }

        $baseConfig = [
            'controlName'   => $fieldName,
            'name'          => $fieldName,
            'current_value' => $value,
            'label'         => $label,
            'hint'          => $hint,
            'required'      => $required,
            'options'       => $options,
            'step'          => ( $phpType === 'float' ) ? '0.01' : '1',
        ];

        unset( $overrides['controlType'], $overrides['options'] );
        $finalConfig = array_merge( $baseConfig, $overrides );

        return new SmartyControl( $detectedType, $finalConfig, $this->smarty );
    }
}
