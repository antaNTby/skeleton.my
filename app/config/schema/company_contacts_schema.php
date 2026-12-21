<?php
// Auto-generated table schema for 'company_contacts'
return array (
  'table_info' => 
  array (
    'name' => 'company_contacts',
    'primaryKey' => 'id',
    'fieldsList' => 'id,company_id,address_type,address_text,phone,email,other,contact_person,is_primary,note',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'address_type',
    3 => 'address_text',
    4 => 'phone',
    5 => 'email',
    6 => 'other',
    7 => 'contact_person',
    8 => 'is_primary',
    9 => 'note',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'address_type',
    3 => 'address_text',
    4 => 'phone',
    5 => 'email',
    6 => 'other',
    7 => 'contact_person',
    8 => 'is_primary',
    9 => 'note',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'address_type',
    3 => 'is_primary',
  ),
  'search_fields' => 
  array (
    0 => 'address_text',
    1 => 'phone',
    2 => 'email',
    3 => 'other',
    4 => 'contact_person',
    5 => 'note',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'address_text',
  ),
  'not_null_fields' => 
  array (
    0 => 'address_text',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'company_id' => 'int',
    'address_type' => 'string',
    'address_text' => 'string',
    'phone' => 'string',
    'email' => 'string',
    'other' => 'string',
    'contact_person' => 'string',
    'is_primary' => 'bool',
    'note' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'company_id' => 'int unsigned',
    'address_type' => 'enum(\'legal\',\'postal\',\'delivery\',\'other\')',
    'address_text' => 'text',
    'phone' => 'varchar(50)',
    'email' => 'varchar(100)',
    'other' => 'varchar(1000)',
    'contact_person' => 'varchar(255)',
    'is_primary' => 'tinyint(1)',
    'note' => 'varchar(255)',
  ),
  'comments' => 
  array (
    'id' => 'id',
    'company_id' => 'Организация (Ссылка на организацию)',
    'address_type' => 'Вид (Вид адреса (Юридический, почтовый и пр))',
    'address_text' => 'Адрес (Полный адрес текстом)',
    'phone' => 'Телефон для связи',
    'email' => 'Электронная почта',
    'other' => 'Прочие (Прочие данные)',
    'contact_person' => 'Котакт (ФИО ответственного лица)',
    'is_primary' => 'Основной (Является ли контакт основным)',
    'note' => 'Примечание',
  ),
  'labels' => 
  array (
    'id' => 'id',
    'company_id' => 'Организация',
    'address_type' => 'Вид',
    'address_text' => 'Адрес',
    'phone' => 'phone',
    'email' => 'email',
    'other' => 'Прочие',
    'contact_person' => 'Котакт',
    'is_primary' => 'Основной',
    'note' => 'Примечание',
  ),
  'hints' => 
  array (
    'id' => '',
    'company_id' => 'Ссылка на организацию',
    'address_type' => 'Вид адреса (Юридический, почтовый и пр)',
    'address_text' => 'Полный адрес текстом',
    'phone' => 'Телефон для связи',
    'email' => 'Электронная почта',
    'other' => 'Прочие данные',
    'contact_person' => 'ФИО ответственного лица',
    'is_primary' => 'Является ли контакт основным',
    'note' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'company_id' => NULL,
    'address_type' => 'legal',
    'address_text' => NULL,
    'phone' => 'Н/Д',
    'email' => 'Н/Д',
    'other' => 'Н/Д',
    'contact_person' => NULL,
    'is_primary' => '0',
    'note' => NULL,
  ),
  'relations' => true,
);
