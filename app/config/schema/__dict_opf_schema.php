<?php
// Auto-generated table schema for '__dict_opf'
return array (
  'table_info' => 
  array (
    'name' => '__dict_opf',
    'primaryKey' => 'id',
    'fieldsList' => 'id,short_name,full_name,custom_name,opf_type',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'short_name',
    2 => 'full_name',
    3 => 'custom_name',
    4 => 'opf_type',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'short_name',
    2 => 'full_name',
    3 => 'custom_name',
    4 => 'opf_type',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'opf_type',
  ),
  'search_fields' => 
  array (
    0 => 'short_name',
    1 => 'full_name',
    2 => 'custom_name',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'opf_type',
  ),
  'not_null_fields' => 
  array (
    0 => 'opf_type',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'short_name' => 'string',
    'full_name' => 'string',
    'custom_name' => 'string',
    'opf_type' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int',
    'short_name' => 'varchar(500)',
    'full_name' => 'varchar(500)',
    'custom_name' => 'varchar(1000)',
    'opf_type' => 'enum(\'commercial\',\'non-commercial\')',
  ),
  'comments' => 
  array (
  ),
  'labels' => 
  array (
    'id' => 'id',
    'short_name' => 'short_name',
    'full_name' => 'full_name',
    'custom_name' => 'custom_name',
    'opf_type' => 'opf_type',
  ),
  'hints' => 
  array (
    'id' => '',
    'short_name' => '',
    'full_name' => '',
    'custom_name' => '',
    'opf_type' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'short_name' => NULL,
    'full_name' => NULL,
    'custom_name' => NULL,
    'opf_type' => NULL,
  ),
  'relations' => true,
);
