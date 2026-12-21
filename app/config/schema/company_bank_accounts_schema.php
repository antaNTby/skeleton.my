<?php
// Auto-generated table schema for 'company_bank_accounts'
return array (
  'table_info' => 
  array (
    'name' => 'company_bank_accounts',
    'primaryKey' => 'id',
    'fieldsList' => 'id,company_id,iban,bic,bank_name,currency,is_primary,is_active,note,created_at,updated_at',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'iban',
    3 => 'bic',
    4 => 'bank_name',
    5 => 'currency',
    6 => 'is_primary',
    7 => 'is_active',
    8 => 'note',
    9 => 'created_at',
    10 => 'updated_at',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'iban',
    3 => 'bic',
    4 => 'bank_name',
    5 => 'currency',
    6 => 'is_primary',
    7 => 'is_active',
    8 => 'note',
    9 => 'created_at',
    10 => 'updated_at',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'is_primary',
    3 => 'is_active',
  ),
  'search_fields' => 
  array (
    0 => 'company_id',
    1 => 'iban',
    2 => 'bic',
    3 => 'bank_name',
    4 => 'currency',
    5 => 'note',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
  ),
  'required_fields' => 
  array (
    0 => 'iban',
    1 => 'bic',
    2 => 'bank_name',
    3 => 'company_id',
  ),
  'not_null_fields' => 
  array (
    0 => 'iban',
    1 => 'bic',
    2 => 'bank_name',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'company_id' => 'int',
    'iban' => 'string',
    'bic' => 'string',
    'bank_name' => 'string',
    'currency' => 'string',
    'is_primary' => 'bool',
    'is_active' => 'bool',
    'note' => 'string',
    'created_at' => 'string',
    'updated_at' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'company_id' => 'int unsigned',
    'iban' => 'varchar(28)',
    'bic' => 'varchar(11)',
    'bank_name' => 'varchar(255)',
    'currency' => 'char(3)',
    'is_primary' => 'tinyint(1)',
    'is_active' => 'tinyint(1)',
    'note' => 'varchar(255)',
    'created_at' => 'timestamp',
    'updated_at' => 'timestamp',
  ),
  'comments' => 
  array (
    'id' => 'id',
    'company_id' => 'Организация (Организация, которой принадлежит счет)',
    'iban' => 'IBAN',
    'bic' => 'BIC',
    'bank_name' => 'Название (Название банка)',
    'currency' => 'Валюта (Валюта счета)',
    'is_primary' => 'Основной (Основной счёт)',
    'is_active' => 'Действующий (Действующий счёт)',
    'note' => 'Примечание (Примечание к счету)',
    'created_at' => 'created_at',
    'updated_at' => 'updated_at',
  ),
  'labels' => 
  array (
    'id' => 'id',
    'company_id' => 'Организация',
    'iban' => 'IBAN',
    'bic' => 'BIC',
    'bank_name' => 'Название',
    'currency' => 'Валюта',
    'is_primary' => 'Основной',
    'is_active' => 'Действующий',
    'note' => 'Примечание',
    'created_at' => 'created_at',
    'updated_at' => 'updated_at',
  ),
  'hints' => 
  array (
    'id' => '',
    'company_id' => 'Организация, которой принадлежит счет',
    'iban' => '',
    'bic' => '',
    'bank_name' => 'Название банка',
    'currency' => 'Валюта счета',
    'is_primary' => 'Основной счёт',
    'is_active' => 'Действующий счёт',
    'note' => 'Примечание к счету',
    'created_at' => '',
    'updated_at' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'company_id' => NULL,
    'iban' => NULL,
    'bic' => NULL,
    'bank_name' => NULL,
    'currency' => 'BYN',
    'is_primary' => '0',
    'is_active' => '1',
    'note' => NULL,
    'created_at' => 'CURRENT_TIMESTAMP',
    'updated_at' => 'CURRENT_TIMESTAMP',
  ),
  'relations' => true,
);
