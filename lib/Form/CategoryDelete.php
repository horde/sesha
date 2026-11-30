<?php

/**
 * Copyright 2004-2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.php.
 *
 * @author  Bo Daley <bo@darkwork.net>
 * @package Sesha
 */

class Sesha_Form_CategoryDelete extends Horde_Form
{
    public function __construct($vars)
    {
        parent::__construct($vars);

        $this->appendButtons(_("Delete Category"));
        $params = ['yes' => _("Yes"),
            'no' => _("No")];
        $desc = _("Really delete this category?");

        $this->addHidden('', 'actionID', 'text', false, false, null, ['delete_category']);
        $this->addHidden('', 'category_id', 'text', false, false, null);
        $this->addVariable(_("Confirm"), 'confirm', 'enum', true, false, $desc, [$params]);
    }

}
