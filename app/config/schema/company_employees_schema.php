<?php
// Auto-generated table schema for 'company_employees'
return array (
  'table_info' => 
  array (
    'name' => 'company_employees',
    'primaryKey' => 'id',
    'fieldsList' => 'id,company_id,unp,title_nom,title_gen,name_nom,name_gen,reason,gender,credits,is_active,note',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'unp',
    3 => 'title_nom',
    4 => 'title_gen',
    5 => 'name_nom',
    6 => 'name_gen',
    7 => 'reason',
    8 => 'gender',
    9 => 'credits',
    10 => 'is_active',
    11 => 'note',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'unp',
    3 => 'title_nom',
    4 => 'title_gen',
    5 => 'name_nom',
    6 => 'name_gen',
    7 => 'reason',
    8 => 'gender',
    9 => 'credits',
    10 => 'is_active',
    11 => 'note',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'company_id',
    2 => 'gender',
    3 => 'is_active',
  ),
  'search_fields' => 
  array (
    0 => 'unp',
    1 => 'title_nom',
    2 => 'title_gen',
    3 => 'name_nom',
    4 => 'name_gen',
    5 => 'reason',
    6 => 'credits',
    7 => 'note',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'name_nom',
    1 => 'name_gen',
  ),
  'not_null_fields' => 
  array (
    0 => 'name_nom',
    1 => 'name_gen',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'company_id' => 'int',
    'unp' => 'string',
    'title_nom' => 'string',
    'title_gen' => 'string',
    'name_nom' => 'string',
    'name_gen' => 'string',
    'reason' => 'string',
    'gender' => 'string',
    'credits' => 'string',
    'is_active' => 'bool',
    'note' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'company_id' => 'int unsigned',
    'unp' => 'char(9)',
    'title_nom' => 'varchar(500)',
    'title_gen' => 'varchar(500)',
    'name_nom' => 'varchar(500)',
    'name_gen' => 'varchar(500)',
    'reason' => 'varchar(1000)',
    'gender' => 'enum(\'male\',\'female\')',
    'credits' => 'varchar(1000)',
    'is_active' => 'tinyint(1)',
    'note' => 'varchar(255)',
  ),
  'comments' => 
  array (
    'id' => 'id',
    'company_id' => 'Ссылка на организацию',
    'unp' => 'УНП организации для документов',
    'title_nom' => 'Должность (Им. падеж)',
    'title_gen' => 'Должность (Род. падеж)',
    'name_nom' => 'ФИО (Им. падеж)',
    'name_gen' => 'ФИО (Род. падеж)',
    'reason' => 'Основание полномочий',
    'gender' => 'Пол',
    'credits' => 'Контактные данные сотрудника',
    'is_active' => 'Действующий ли руководитель',
    'note' => 'Примечание',
  ),
  'labels' => 
  array (
    'id' => 'id',
    'company_id' => 'Ссылка на организацию',
    'unp' => 'УНП организации для документов',
    'title_nom' => 'Должность',
    'title_gen' => 'Должность',
    'name_nom' => 'ФИО',
    'name_gen' => 'ФИО',
    'reason' => 'Основание полномочий',
    'gender' => 'Пол',
    'credits' => 'Контактные данные сотрудника',
    'is_active' => 'Действующий ли руководитель',
    'note' => 'Примечание',
  ),
  'hints' => 
  array (
    'id' => '',
    'company_id' => '',
    'unp' => '',
    'title_nom' => 'Им. падеж',
    'title_gen' => 'Род. падеж',
    'name_nom' => 'Им. падеж',
    'name_gen' => 'Род. падеж',
    'reason' => '',
    'gender' => '',
    'credits' => '',
    'is_active' => '',
    'note' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'company_id' => NULL,
    'unp' => NULL,
    'title_nom' => 'Директор',
    'title_gen' => 'Директора',
    'name_nom' => NULL,
    'name_gen' => NULL,
    'reason' => 'Устава',
    'gender' => NULL,
    'credits' => NULL,
    'is_active' => '1',
    'note' => NULL,
  ),
  'relations' => true,
);
