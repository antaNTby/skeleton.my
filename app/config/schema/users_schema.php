<?php
// Auto-generated table schema for 'users'
return array (
  'table_info' => 
  array (
    'name' => 'users',
    'primaryKey' => 'id',
    'fieldsList' => 'id,username,email,password_hash,password_raw,is_active,login_count,role,created_at,last_login',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'username',
    2 => 'email',
    3 => 'password_hash',
    4 => 'password_raw',
    5 => 'is_active',
    6 => 'login_count',
    7 => 'role',
    8 => 'created_at',
    9 => 'last_login',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'username',
    2 => 'email',
    3 => 'password_hash',
    4 => 'password_raw',
    5 => 'is_active',
    6 => 'login_count',
    7 => 'role',
    8 => 'created_at',
    9 => 'last_login',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'is_active',
    2 => 'login_count',
    3 => 'role',
  ),
  'search_fields' => 
  array (
    0 => 'username',
    1 => 'email',
    2 => 'password_hash',
    3 => 'password_raw',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'username',
    1 => 'email',
    2 => 'password_hash',
  ),
  'not_null_fields' => 
  array (
    0 => 'username',
    1 => 'email',
    2 => 'password_hash',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'username' => 'string',
    'email' => 'string',
    'password_hash' => 'string',
    'password_raw' => 'string',
    'is_active' => 'bool',
    'login_count' => 'int',
    'role' => 'string',
    'created_at' => 'string',
    'last_login' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int',
    'username' => 'varchar(50)',
    'email' => 'varchar(255)',
    'password_hash' => 'varchar(255)',
    'password_raw' => 'varchar(255)',
    'is_active' => 'tinyint(1)',
    'login_count' => 'int unsigned',
    'role' => 'enum(\'administrator\',\'user\',\'guest\')',
    'created_at' => 'timestamp',
    'last_login' => 'datetime',
  ),
  'comments' => 
  array (
    'id' => 'id',
    'username' => 'username',
    'email' => 'email',
    'password_hash' => 'password_hash',
    'password_raw' => 'password_raw',
    'is_active' => 'is_active',
    'login_count' => 'login_count',
    'role' => 'role',
    'created_at' => 'created_at',
    'last_login' => 'last_login',
  ),
  'labels' => 
  array (
    'id' => 'id',
    'username' => 'username',
    'email' => 'email',
    'password_hash' => 'password_hash',
    'password_raw' => 'password_raw',
    'is_active' => 'is_active',
    'login_count' => 'login_count',
    'role' => 'role',
    'created_at' => 'created_at',
    'last_login' => 'last_login',
  ),
  'hints' => 
  array (
    'id' => '',
    'username' => '',
    'email' => '',
    'password_hash' => '',
    'password_raw' => '',
    'is_active' => '',
    'login_count' => '',
    'role' => '',
    'created_at' => '',
    'last_login' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'username' => NULL,
    'email' => NULL,
    'password_hash' => NULL,
    'password_raw' => NULL,
    'is_active' => '1',
    'login_count' => '0',
    'role' => 'user',
    'created_at' => 'CURRENT_TIMESTAMP',
    'last_login' => NULL,
  ),
  'relations' => true,
);
