<?php
// Strict database relations (FOREIGN KEY)
return array (
  '__dict_opf' => 
  array (
    'companies_as_opf' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'opf_id',
      'owner_key' => 'id',
    ),
  ),
  'companies' => 
  array (
    'opf' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => '__dict_opf',
      'foreign_key' => 'opf_id',
      'owner_key' => 'id',
      'display_field' => 'short_name',
    ),
    'bank_accounts' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'company_bank_accounts',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
    ),
    'contacts' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'company_contacts',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
    ),
    'employees' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'company_employees',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
    ),
    'contracts_as_buyer' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'contracts',
      'foreign_key' => 'buyer_id',
      'owner_key' => 'id',
    ),
    'contracts_as_seller' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'contracts',
      'foreign_key' => 'seller_id',
      'owner_key' => 'id',
    ),
    'invoices_as_buyer' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'invoices',
      'foreign_key' => 'buyer_id',
      'owner_key' => 'id',
    ),
    'invoices_as_seller' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'invoices',
      'foreign_key' => 'seller_id',
      'owner_key' => 'id',
    ),
    'orders_as_buyer' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'orders',
      'foreign_key' => 'buyer_id',
      'owner_key' => 'id',
    ),
    'orders_as_seller' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'orders',
      'foreign_key' => 'seller_id',
      'owner_key' => 'id',
    ),
  ),
  'company_bank_accounts' => 
  array (
    'company' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
  ),
  'company_contacts' => 
  array (
    'company' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
  ),
  'company_employees' => 
  array (
    'company' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'company_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
  ),
  'invoices' => 
  array (
    'contracts' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'contracts',
      'foreign_key' => 'invoice_id',
      'owner_key' => 'id',
    ),
    'buyer' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'buyer_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
    'order' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'orders',
      'foreign_key' => 'order_id',
      'owner_key' => 'id',
      'display_field' => 'id',
    ),
    'seller' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'seller_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
  ),
  'orders' => 
  array (
    'invoices' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'invoices',
      'foreign_key' => 'order_id',
      'owner_key' => 'id',
    ),
    'buyer' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'buyer_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
    'seller' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'companies',
      'foreign_key' => 'seller_id',
      'owner_key' => 'id',
      'display_field' => 'name',
    ),
  ),
  'user_tokens' => 
  array (
    'user' => 
    array (
      'type' => 'belongsTo',
      'source' => 'foreign_key',
      'table' => 'users',
      'foreign_key' => 'user_id',
      'owner_key' => 'id',
      'display_field' => 'username',
    ),
  ),
  'users' => 
  array (
    'tokens' => 
    array (
      'type' => 'hasMany',
      'source' => 'foreign_key',
      'table' => 'user_tokens',
      'foreign_key' => 'user_id',
      'owner_key' => 'id',
    ),
  ),
);
