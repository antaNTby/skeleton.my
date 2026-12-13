<?php

declare ( strict_types = 1 );

namespace App\Utils\Schema;

use RuntimeException;
use Smarty\Smarty;

class SmartyControl
{
    public function __construct(
        private readonly string $type,
        private readonly array  $config,
        private readonly Smarty $smarty,
    ) {
    }

    /**
     * Возвращает строковый идентификатор типа контрола (например: 'hidden', 'textarea', 'select_search')
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Рендерит шаблон контрола из templates/smarty_controls/{type}.tpl.html
     */

    public function render(): string
    {
        $templatePath = 'smarty_controls/' . $this->type . '.tpl.html';

        if ( !$this->smarty->templateExists( $templatePath ) ) {
            $fallbackPath = 'smarty_controls/errorSmartyControlTemplate.tpl.html';
            if ( $this->smarty->templateExists( $fallbackPath ) ) {
                $data = $this->smarty->createData( $this->smarty );
                $data->assign( 'error_message', "Шаблон контрола не найден: {$templatePath}" );
                $data->assign( 'control_type', $this->type );
                $data->assign( $this->config );

                return $this->smarty->fetch( $fallbackPath, $data );
            }

            throw new RuntimeException( "Шаблон контрола не найден: {$templatePath}" );
        }

        $data = $this->smarty->createData( $this->smarty );
        foreach ( $this->config as $key => $value ) {
            $data->assign( (string) $key, $value );
        }

        return $this->smarty->fetch( $templatePath, $data );
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * Возвращает заданную ширину контрола (например: 'col-md-4', 'col-12', '200px') или null
     */
    public function getWidth(): ?string
    {
        $width = $this->config['width'] ?? null;

        return ( $width !== null && $width !== '' ) ? (string) $width : null;
    }

}
