<?php

/**
 * This class is the search form that will be responsible for finding
 * everything.
 *
 * Copyright 2004-2026 Andrew Coleman <mercury@appisolutions.net>
 * Copyright 2004-2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author  Andrew Coleman <mercury@appisolutions.net>
 * @package Sesha
 */
use Horde\Util\Variables;

class Sesha_Form_Search extends Horde_Form
{
    /**
     * Basic constructor for the SearchForm.
     *
     * @param  Horde_Variables|Variables $vars  The default variables to use.
     */
    public function __construct($vars)
    {
        parent::__construct($vars, _("Search The Inventory"));

        $this->appendButtons(_("Search"));
        $this->addHidden('', 'actionId', 'text', true);

        $this->addVariable(
            _("Search these properties"),
            'location',
            'multienum',
            true,
            false,
            null,
            [[
                Sesha::SEARCH_ID            => _("Stock ID"),
                Sesha::SEARCH_NAME          => _("Item Name"),
                Sesha::SEARCH_NOTE          => _("Item Note"),
                Sesha::SEARCH_PROPERTY      => _("Property Value")]]
        );
        $this->addVariable(_("For this value"), 'criteria', 'text', true);
        $this->addVariable(_("Only exact matches"), 'exact', 'boolean', true, false);
    }

}
