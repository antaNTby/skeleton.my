<?php
// Cache for table 'invoices'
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
    4 => 'amount',
  ),
  'search_fields' => 
  array (
    0 => 'number',
    1 => 'status',
    2 => 'currency',
    3 => 'payment_terms',
    4 => 'due_date',
    5 => 'notes',
    6 => 'file_path',
    7 => 'created_at',
    8 => 'updated_at',
  ),
  'sort_fields' => 
  array (
    0 => 'id',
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
  'relations' => true,
);
