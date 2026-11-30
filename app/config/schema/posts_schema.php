<?php
// Cache for table 'posts'
return array (
  'table_info' => 
  array (
    'name' => 'posts',
    'primaryKey' => 'id',
    'fieldsList' => 'id,title,content,created_at,updated_at',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'title',
    2 => 'content',
    3 => 'created_at',
    4 => 'updated_at',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'title',
    2 => 'content',
    3 => 'created_at',
    4 => 'updated_at',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
  ),
  'search_fields' => 
  array (
    0 => 'title',
    1 => 'content',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'title' => 'string',
    'content' => 'string',
    'created_at' => 'string',
    'updated_at' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'title' => 'varchar(255)',
    'content' => 'text',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
  ),
  'comments' => 
  array (
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'title' => NULL,
    'content' => NULL,
    'created_at' => NULL,
    'updated_at' => NULL,
  ),
  'relations' => false,
);
