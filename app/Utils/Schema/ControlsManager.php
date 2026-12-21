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

    /**
     * Справочник всех доступных типов контролов с описанием (синхронизирован с папкой smarty_controls)
     *
     * @var array<string, array{label: string, description: string, supportsOptions: bool}>
     */
    public const AVAILABLE_CONTROLS = [
        'hidden'           => [
            'label'           => 'Скрытое поле (hidden)',
            'description'     => 'Невидимое поле формы (обычно для первичного ключа id)',
            'supportsOptions' => false,
        ],
        'badge'            => [
            'label'           => 'Бейдж только для чтения (badge)',
            'description'     => 'Нередактируемый бейдж со значением и скрытым input',
            'supportsOptions' => false,
        ],
        'input_text'       => [
            'label'           => 'Строка текста (input_text)',
            'description'     => 'Стандартное однострочное текстовое поле',
            'supportsOptions' => false,
        ],
        'input_datalist'   => [
            'label'           => 'Текст с подсказками (input_datalist)',
            'description'     => 'Текстовое поле с выпадающими подсказками datalist',
            'supportsOptions' => true,
        ],
        'textarea'         => [
            'label'           => 'Многострочный текст (textarea)',
            'description'     => 'Текстовая область для длинных описаний, примечаний и JSON',
            'supportsOptions' => false,
        ],
        'input_number'     => [
            'label'           => 'Число (input_number)',
            'description'     => 'Числовое поле для целых чисел и сумм с плавающей точкой',
            'supportsOptions' => false,
        ],
        'input_email'      => [
            'label'           => 'Email (input_email)',
            'description'     => 'Поле ввода электронной почты с браузерной валидацией',
            'supportsOptions' => false,
        ],
        'input_unp'        => [
            'label'           => 'УНП РБ (input_unp)',
            'description'     => 'Маскированное поле для 9-значного УНП формата 000 000 000',
            'supportsOptions' => false,
        ],
        'input_date'       => [
            'label'           => 'Дата (input_date)',
            'description'     => 'Выбор календарной даты (YYYY-MM-DD)',
            'supportsOptions' => false,
        ],
        'input_datetime'   => [
            'label'           => 'Дата и время (input_datetime)',
            'description'     => 'Поле выбора даты и времени (datetime-local)',
            'supportsOptions' => false,
        ],
        'checkbox'         => [
            'label'           => 'Чекбокс (checkbox)',
            'description'     => 'Одиночный флажок Да / Нет',
            'supportsOptions' => false,
        ],

        'checkbox_buttons' => [
            'label'           => 'Кнопки-флажки (checkbox_buttons)',
            'description'     => 'Одиночная кнопка-переключатель или группа кнопок множественного выбора (btn-check)',
            'supportsOptions' => true,
        ],
        'switch'           => [
            'label'           => 'Переключатель (switch)',
            'description'     => 'Булевый тумблер Да / Нет (tinyint(1))',
            'supportsOptions' => false,
        ],
        'radio'            => [
            'label'           => 'Радиокнопки (radio)',
            'description'     => 'Выбор одного значения из небольшого списка (ENUM)',
            'supportsOptions' => true,
        ],

        'radio_buttons'    => [
            'label'           => 'Кнопки-переключатели (radio_buttons)',
            'description'     => 'Группа кнопок выбора одного значения (Bootstrap btn-check)',
            'supportsOptions' => true,
        ],
        'select'           => [
            'label'           => 'Выпадающий список (select)',
            'description'     => 'Классический селект для ENUM и небольших справочников',
            'supportsOptions' => true,
        ],
        'select_search'    => [
            'label'           => 'Список с поиском (select_search)',
            'description'     => 'Выпадающий список с живым поиском для больших таблиц связей',
            'supportsOptions' => true,
        ],
        'relation_select'  => [
            'label'           => 'Связанная запись (relation_select)',
            'description'     => 'Выпадающий список с поиском по связанной таблице внешнего ключа.',
            'supportsOptions' => true,
        ],
    ];

    /** @var array<string, array<int|string, string>> Кэш опций связей в рамках запроса */
    private array $relationOptionsCache = [];

    /** @var array<string, array{label: string, description: string, supportsOptions: bool}>|null */
    protected ?array $resolvedCatalog = null;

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
 * Каталог всех доступных типов контролов (проверяет наличие файлов .tpl.html на диске)
 *
 * @return array<string, array{label: string, description: string, supportsOptions: bool}>
 */
    public function getCatalog(): array
    {
        if ( $this->resolvedCatalog !== null ) {
            return $this->resolvedCatalog;
        }

        $controlsDir = rtrim( TEMPLATE_DIR, '/\\' ) . DIRECTORY_SEPARATOR . 'smarty_controls';
        $catalog     = [];

        // 1. Валидируем описанные контролы из AVAILABLE_CONTROLS по наличию файла на диске
        foreach ( self::AVAILABLE_CONTROLS as $key => $meta ) {
            $filePath = $controlsDir . DIRECTORY_SEPARATOR . $key . '.tpl.html';
            if ( is_file( $filePath ) ) {
                $catalog[$key] = $meta;
            }
        }

        // 2. Автоматически подхватываем новые *.tpl.html (кроме служебных _*.tpl.html), если их ещё нет в константе
        if ( is_dir( $controlsDir ) ) {
            $files = glob( $controlsDir . DIRECTORY_SEPARATOR . '*.tpl.html' ) ?: [];
            foreach ( $files as $file ) {
                $baseName = basename( $file, '.tpl.html' );
                if ( str_starts_with( $baseName, '_' ) || isset( $catalog[$baseName] ) ) {
                    continue;
                }

                $catalog[$baseName] = [
                    'label' => "Пользовательский ({$baseName})",
                    'description' => "Автообнаруженный шаблон {$baseName}.tpl.html",
                    'supportsOptions' => false,
                ];
            }
        }

        $this->resolvedCatalog = $catalog;

        return $this->resolvedCatalog;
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
/**
 * Собрать набор контролов для формы создания / редактирования таблицы
 *
 * @return array<string, SmartyControl>
 */

    public function buildForTable(
        string         $tableName,
        array | object $rowData = [],
        array          $selectOptions = [],
        array          $fieldOverrides = [],
        bool           $defaultInlineSave = false
    ): array {
        $schema   = $this->schemaManager->get( $tableName );
        $controls = [];

        $dataArr = is_object( $rowData )
        ? ( method_exists( $rowData, 'getData' ) ? $rowData->getData() : get_object_vars( $rowData ) )
        : $rowData;

        $pkName         = $schema->primaryKey;
        $recordId       = $dataArr[$pkName] ?? null;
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

            $overrides['tableName'] ??= $tableName;
            if ( $recordId !== null && $recordId !== '' ) {
                $overrides['recordId'] ??= $recordId;
                if ( $field !== $pkName && !isset( $overrides['inline_save'] ) ) {
                    $overrides['inline_save'] = $defaultInlineSave;
                }
            } else {
                $overrides['inline_save'] = false;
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
            $comment    = $schema->comments[$field] ?? '';

            [$fallbackLabel] = $this->schemaManager->splitLabelAndHint( $comment, $field );
            $label           = ( $schema->labels[$field] ?? '' ) !== '' ? $schema->labels[$field] : $fallbackLabel;

            $overrides = [
                'name' => "filter[{$field}]",
                'current_value' => $currentVal,
                'label'         => $label,
                'hint'          => '',
                'required'      => false,
                'inline_save'   => false,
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
// app/Utils/Schema/ControlsManager.php

    public function createForField(
        TableSchema $schema,
        string      $fieldName,
        mixed       $value = null,
        array       $overrides = []
    ): SmartyControl {
        $phpType = $schema->fieldTypes[$fieldName] ?? 'string';
        $sqlType = strtolower( $schema->sqlTypes[$fieldName] ?? '' );
        $comment = $schema->comments[$fieldName] ?? '';

        [$fallbackLabel, $fallbackHint] = $this->schemaManager->splitLabelAndHint( $comment, $fieldName );

        $label = ( $schema->labels[$fieldName] ?? '' ) !== '' ? $schema->labels[$fieldName] : $fallbackLabel;
        $hint  = $schema->hints[$fieldName] ?? $fallbackHint;

        $required = in_array( $fieldName, $schema->requiredFields, true );

        // Приоритет: явный override -> сохранённый/автоопределённый тип из кэша
        $detectedType = $overrides['controlType'] ?? $this->getControlType( $schema->tableName, $fieldName );

        // Проверяем, является ли поле внешним ключом belongsTo
        $relationMeta = $this->relationManager->findByForeignKey( $schema->tableName, $fieldName );

        // Если это внешний ключ и тип не переопределён жёстко (например, в 'hidden' или 'badge') — используем 'relation_select'
        if (
            $relationMeta !== null &&
            !isset( $overrides['controlType'] ) &&
            in_array( $detectedType, ['select', 'select_search'], true )
        ) {
            $detectedType = 'relation_select';
        }

        $options = $this->resolveOptions( $schema, $fieldName, $sqlType, $detectedType, $overrides );

        // Если для обычного select передали больше 8 вариантов из БД и тип не зафиксирован жёстко — переключаем на select_search
        if ( $detectedType === 'select' && !isset( $overrides['controlType'] ) && count( $options ) > 8 ) {
            $detectedType = 'select_search';
        }

        $baseConfig = [
            'tableName'     => $schema->tableName,
            'controlName'   => $fieldName,
            'name'          => $fieldName,
            'current_value' => $value,
            'label'         => $label,
            'hint'          => $hint,
            'required'      => $required,
            'options'       => $options,
            'step'          => ( $phpType === 'float' ) ? '0.01' : '1',
        ];

        if ( $relationMeta !== null ) {
            $targetTable                  = (string) ( $relationMeta['table'] ?? '' );
            $baseConfig['relation_table'] = $targetTable;

            if ( $targetTable !== '' ) {
                $baseConfig['relation_url'] = "/MySubs/{$targetTable}/edit/{id}";
            }
        }

        unset( $overrides['controlType'], $overrides['options'] );
        $finalConfig = array_merge( $baseConfig, $overrides );

        return new SmartyControl( $detectedType, $finalConfig, $this->smarty );
    }

}
################################################################
################################################################
################################################################
################################################################
################################################################

/*

Как включать inline_save на практике

1. Для всей формы редактирования (в MySubModelController::edit()):
Передайте defaultInlineSave: true — тогда на странице редактирования у каждого изменённого поля сразу появится кнопка ✓ для мгновенного сохранения без перезагрузки всей формы:php
$controls = $this->controlsManager->buildForTable(
    tableName: $this->tableName,
    rowData: $record,
    selectOptions: $selectOptions,
    fieldOverrides: $subModel->getFieldOverrides(),
    defaultInlineSave: true
);
Используйте код с осторожностью.
2. Точечно для отдельных полей в модели (через getFieldOverrides()):php
public function getFieldOverrides(): array
{
    return [
        'note'   => ['inline_save' => true, 'width' => 'col-12'],
        'status' => ['inline_save' => true, 'width' => 'col-md-4'],
    ];
}

Все параметры, которые сейчас поддерживаются в ControlsManager, SmartyControl и базовом шаблоне _base_control.tpl.html, делятся на 5 логических групп.

1. Идентификация и привязка к данным

• controlName (string) — имя колонки в БД (например, 'unp', 'company_id'). Подставляется автоматически.
• name (string) — HTML-атрибут name (по умолчанию равен controlName; в фильтрах перезаписывается на 'filter[company_id]').
• id (string) — HTML-атрибут id (по умолчанию строится из name и index).
• index (string|int) — индекс элемента для табличных форм/массивов (превращает имя в items[0] и ID в items_0).
• current_value (mixed) — текущее значение поля из БД или POST-запроса.
• params (array) — ассоциативный массив, из которого можно передать любые параметры скопом (автоматически распаковывается в _base_control.tpl.html).

2. Оформление, подписи и сетка

• label (string) — заголовок поля <label> (извлекается из комментария колонки до скобок).
• hint (string) — подсказка под полем (извлекается из комментария колонки внутри скобок (...)).
• placeholder (string) — текст-подсказка внутри пустого инпута.
• width (string) — ширина контрола:
    • Если начинается с 'col' (например, 'col-12 col-md-4') — применяется к колонке Bootstrap-сетки в form.tpl.html.
    • Если задано в единицах CSS ('180px', '25ex') — применяется через style="width: ..." к обёртке, а ячейка сетки становится col-auto.
• wrapper_class (string) — CSS-класс обёртки контрола (по умолчанию 'mb-2').
• text_align (string) — выравнивание текста внутри инпута ('text-start', 'text-center', 'text-end').

3. Состояние и валидация

• required (bool) — обязательность заполнения (required="required" + красная звёздочка * у заголовка).
• readonly (bool) — режим только для чтения (readonly="readonly").
• disabled (bool) — блокировка поля (disabled="disabled").

4. Режим быстрого сохранения (SmartyControlController)

• tableName (string) — имя таблицы в БД (передаётся автоматически из ControlsManager).
• recordId (string|int) — ID редактируемой записи (подставляется автоматически в buildForTable(), если запись уже есть в БД).
• inline_save (bool) — включает кнопку подтверждения ✓ справа от поля при изменении значения (по умолчанию false, можно включить для всей формы через defaultInlineSave: true или для отдельных полей в getFieldOverrides()).
• save_url (string) — адрес AJAX-обработчика (по умолчанию '/api/control/save').

5. Специфические параметры отдельных типов контролов

Тип контрола    Поддерживаемые параметры    Назначение
select, select_search, radio, input_datalist    options (array) Список вариантов в формате ['value' => 'Label'].
select, select_search   empty_label (string)    Текст пустого первого пункта (по умолчанию '-- Не выбрано --').
input_number    step (string), min (num), max (num), positive_only (bool)   Шаг ('1' для целых, '0.01' для float), границы и запрет отрицательных чисел (min="0").
textarea    rows (int)  Высота текстовой области в строках (по умолчанию 3).
switch  switch_label (string)   Текст справа от переключателя.
checkbox    checkbox_label (string), indeterminate (bool)   Текст справа от чекбокса и неопределённое состояние (data-indeterminate="1").
badge   badge_color (string), font_style (string)   Цвет бейджа Bootstrap ('primary', 'success', 'secondary' и т.д.) и стиль шрифта.

*/
