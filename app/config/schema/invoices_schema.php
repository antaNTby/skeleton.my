<?php
// Auto-generated table schema for 'invoices'
return array (
  'table_info' => 
  array (
    'name' => 'invoices',
    'primaryKey' => 'id',
    'fieldsList' => 'id,number,order_id,seller_id,buyer_id,status,amount,currency,payment_terms,due_date,notes,file_path,created_at,updated_at',
  ),
  'fields' => 
  array (
    0 => 'id',
    1 => 'number',
    2 => 'order_id',
    3 => 'seller_id',
    4 => 'buyer_id',
    5 => 'status',
    6 => 'amount',
    7 => 'currency',
    8 => 'payment_terms',
    9 => 'due_date',
    10 => 'notes',
    11 => 'file_path',
    12 => 'created_at',
    13 => 'updated_at',
  ),
  'displayed_fields' => 
  array (
    0 => 'id',
    1 => 'number',
    2 => 'order_id',
    3 => 'seller_id',
    4 => 'buyer_id',
    5 => 'status',
    6 => 'amount',
    7 => 'currency',
    8 => 'payment_terms',
    9 => 'due_date',
    10 => 'notes',
    11 => 'file_path',
    12 => 'created_at',
    13 => 'updated_at',
  ),
  'filter_fields' => 
  array (
    0 => 'id',
    1 => 'order_id',
    2 => 'seller_id',
    3 => 'buyer_id',
    4 => 'status',
    5 => 'amount',
  ),
  'search_fields' => 
  array (
    0 => 'number',
    1 => 'currency',
    2 => 'payment_terms',
    3 => 'notes',
    4 => 'file_path',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
  ),
  'required_fields' => 
  array (
    0 => 'number',
    1 => 'order_id',
    2 => 'seller_id',
    3 => 'buyer_id',
    4 => 'amount',
  ),
  'not_null_fields' => 
  array (
    0 => 'number',
    1 => 'order_id',
    2 => 'seller_id',
    3 => 'buyer_id',
    4 => 'amount',
  ),
  'field_types' => 
  array (
    'id' => 'int',
    'number' => 'string',
    'order_id' => 'int',
    'seller_id' => 'int',
    'buyer_id' => 'int',
    'status' => 'string',
    'amount' => 'float',
    'currency' => 'string',
    'payment_terms' => 'string',
    'due_date' => 'string',
    'notes' => 'string',
    'file_path' => 'string',
    'created_at' => 'string',
    'updated_at' => 'string',
  ),
  'sql_types' => 
  array (
    'id' => 'int unsigned',
    'number' => 'varchar(50)',
    'order_id' => 'int unsigned',
    'seller_id' => 'int unsigned',
    'buyer_id' => 'int unsigned',
    'status' => 'enum(\'draft\',\'sent\',\'paid\',\'overdue\',\'cancelled\')',
    'amount' => 'decimal(12,2)',
    'currency' => 'char(3)',
    'payment_terms' => 'varchar(255)',
    'due_date' => 'date',
    'notes' => 'text',
    'file_path' => 'varchar(500)',
    'created_at' => 'timestamp',
    'updated_at' => 'timestamp',
  ),
  'comments' => 
  array (
    'number' => 'Номер счёта: MMDD-order_id-invoice_id',
    'seller_id' => 'Продавец',
    'buyer_id' => 'Покупатель',
    'file_path' => 'Путь к PDF файлу',
  ),
  'defaults' => 
  array (
    'id' => NULL,
    'number' => NULL,
    'order_id' => NULL,
    'seller_id' => NULL,
    'buyer_id' => NULL,
    'status' => 'draft',
    'amount' => NULL,
    'currency' => 'BYN',
    'payment_terms' => NULL,
    'due_date' => NULL,
    'notes' => NULL,
    'file_path' => NULL,
    'created_at' => 'CURRENT_TIMESTAMP',
    'updated_at' => 'CURRENT_TIMESTAMP',
  ),
  'relations' => true,
);
