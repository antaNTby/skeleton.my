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
}
