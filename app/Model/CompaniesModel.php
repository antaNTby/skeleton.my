<?php

declare ( strict_types = 1 );

namespace App\Model;

class CompaniesModel extends MySubModel
{
    // Конструктор можно не писать — унаследуется от MySubModel

    /**
     * Пример вычисляемого свойства или метода, который теперь будет доступен
     * даже при загрузке через $order->seller->getFormattedUnp()
     */
    public function getFormattedUnp(): string
    {
        $digits = preg_replace( '/\D/', '', (string) ( $this->unp ?? '' ) );
        if ( strlen( $digits ) !== 9 ) {
            return (string) ( $this->unp ?? '' );
        }

        return substr( $digits, 0, 3 ) . ' ' . substr( $digits, 3, 3 ) . ' ' . substr( $digits, 6, 3 );
    }

    public function getEditRelations(): array
    {
        // Убедитесь, что имена ключей совпадают с именами hasMany в вашей карте связей (RelationManager)
        return ['bank_accounts', 'contacts', 'employees'];
    }

    public function getFieldOverrides(): array
    {
        return [
            'opf_id'    => [
                'width' => 'col-12 col-md-3',
            ],
            'name'      => [
                'width' => 'col-12 col-md-6',
            ],
            'unp'       => [
                'width' => 'col-12 col-md-3',
            ],
            'status'    => [
                'controlType' => 'radio_buttons',
                'btn_variant' => 'outline-primary',
                'width'       => 'col-12 col-md-6',
            ],
            'is_actual' => [
                'controlType'  => 'checkbox_buttons',
                'button_label' => 'Актуальный контрагент',
                'btn_variant'  => 'outline-success',
                'width'        => 'col-12 col-md-6',
            ],
            'note'      => [
                'width' => 'col-12',
            ],
        ];
    }

}
