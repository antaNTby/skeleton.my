<?php
// Auto-generated table schema for 'orders'
return array (
  'table_info' => 
  array (
    'name' => 'orders',
    'primaryKey' => 'id',
    'fieldsList' => 'id,seller_id,buyer_id,status,total_amount,currency,description,created_at,updated_at',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'seller_id',
    2 => 'buyer_id',
    3 => 'status',
    4 => 'total_amount',
    5 => 'currency',
    6 => 'description',
    7 => 'created_at',
    8 => 'updated_at',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'seller_id',
    2 => 'buyer_id',
    3 => 'status',
    4 => 'total_amount',
    5 => 'currency',
    6 => 'description',
    7 => 'created_at',
    8 => 'updated_at',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'seller_id',
    2 => 'buyer_id',
    3 => 'status',
    4 => 'total_amount',
  ),
  'search_fields' => 
  array (
    0 => 'currency',
    1 => 'description',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'seller_id',
    1 => 'buyer_id',
  ),
  'not_null_fields' => 
  array (
    0 => 'seller_id',
    1 => 'buyer_id',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'seller_id' => 'int',
    'buyer_id' => 'int',
    'status' => 'string',
    'total_amount' => 'float',
    'currency' => 'string',
    'description' => 'string',
    'created_at' => 'string',
    'updated_at' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'seller_id' => 'int unsigned',
    'buyer_id' => 'int unsigned',
    'status' => 'enum(\'draft\',\'confirmed\',\'processing\',\'completed\',\'cancelled\')',
    'total_amount' => 'decimal(12,2)',
    'currency' => 'char(3)',
    'description' => 'text',
    'created_at' => 'timestamp',
    'updated_at' => 'timestamp',
  ),
  'comments' => 
  array (
    'seller_id' => 'Компания-продавец',
    'buyer_id' => 'Компания-покупатель',
    'id' => 'id',
    'status' => 'status',
    'total_amount' => 'total_amount',
    'currency' => 'currency',
    'description' => 'description',
    'created_at' => 'created_at',
    'updated_at' => 'updated_at',
  ),
  'labels' => 
  array (
    'id' => 'id',
    'seller_id' => 'Компания-продавец',
    'buyer_id' => 'Компания-покупатель',
    'status' => 'status',
    'total_amount' => 'total_amount',
    'currency' => 'currency',
    'description' => 'description',
    'created_at' => 'created_at',
    'updated_at' => 'updated_at',
  ),
  'hints' => 
  array (
    'id' => '',
    'seller_id' => '',
    'buyer_id' => '',
    'status' => '',
    'total_amount' => '',
    'currency' => '',
    'description' => '',
    'created_at' => '',
    'updated_at' => '',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'seller_id' => NULL,
    'buyer_id' => NULL,
    'status' => 'draft',
    'total_amount' => NULL,
    'currency' => 'BYN',
    'description' => NULL,
    'created_at' => 'CURRENT_TIMESTAMP',
    'updated_at' => 'CURRENT_TIMESTAMP',
  ),
  'relations' => true,
);
