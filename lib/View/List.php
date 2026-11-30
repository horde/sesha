<?php

/**
 * The Sesha_View_List class wraps the list view logic to keep the client pages
 * simple.
 *
 * Available fields:
 * - header: (string) The header text related to the listing table.
 * - selectedCategories: (array) The selected categories.
 * - columnHeaders: (array) The columns structure for the result table.
 * - shownProperties: (array) The list of property objects to use.
 * - shownStock: (array) The stock display matrix
 *
 * Copyright 2012-2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author   Ralf Lang <ralf.lang@ralf-lang.de>
 * @category Horde
 * @package  Sesha
 * @license  http://www.horde.org/licenses/gpl GPL
 */
class Sesha_View_List extends Sesha_View_Base
{
    public function __construct(array $config)
    {
        if (!empty($config['what']) && !empty($config['loc'])) {
            $this->title = $this->header = _("Search Results");
            $url = new Horde_Url('list.php');
            $this->backToList = $url->link() . _('Back to stock list') . '</a>';
        } else {
            $this->title = $this->header = _("Available Inventory");
        }
        $this->selectedCategories = is_array($config['selectedCategories'])
            ? $config['selectedCategories']
            : [$config['selectedCategories']];
        if (empty($this->selectedCategories[0])) {
            array_shift($this->selectedCategories);
        }
        $this->shownProperties = $this->properties($config['propertyIds']);
        $this->columnHeaders = $this->columnHeaders(
            $config['sortDir'],
            $config['sortBy']
        );

        $filters = [];
        if (!empty($this->selectedCategories)) {
            $filters[] = ['type' => 'categories',
                'value' => $this->selectedCategories,
                'exact' => $config['exact']];
        }
        if (!empty($config['loc'])) {
            if (in_array(Sesha::SEARCH_ID, $config['loc'])) {
                $filters[] = ['type' => 'stock_id',
                    'exact' => $config['exact'],
                    'value' => $config['what']];
            }
            if (in_array(Sesha::SEARCH_NAME, $config['loc'])) {
                $filters[] = ['type' => 'stock_name',
                    'exact' => $config['exact'],
                    'value' => $config['what']];
            }
            if (in_array(Sesha::SEARCH_NOTE, $config['loc'])) {
                $filters[] = ['type' => 'note',
                    'exact' => $config['exact'],
                    'value' => $config['what']];
            }
            if (in_array(Sesha::SEARCH_PROPERTY, $config['loc'])) {
                $filters[] = [
                    'type' => 'values',
                    'exact' => $config['exact'],
                    'value' => [['values' => [$config['what']]]]];
            }
        }
        $this->shownStock = $this->stock($filters);
        parent::__construct($config);
    }

    /**
     * Retrieves all categories from driver.
     *
     * @return array  List of Sesha_Entity_Category objects.
     */
    public function allCategories()
    {
        return Sesha::listCategories();
    }

    /**
     * Builds column header array out of the list of properties and default
     * attributes.
     */
    protected function columnHeaders($sortdir, $sortby)
    {
        $prefs_url = Horde::url($GLOBALS['registry']->get('webroot', 'horde') . '/services/prefs/', true);
        $sortdirclass = $sortdir ? 'sortup' : 'sortdown';
        $baseurl = Horde::url('list.php');
        $column_headers = [
            ['id' => 's' . Sesha::SORT_STOCKID,
                'class' => $sortby == Sesha::SORT_STOCKID ? ' class="' . $sortdirclass . '"' : '',
                'link' => Horde::link($baseurl->copy()->add('sortby', Sesha::SORT_STOCKID), _("Sort by stock ID"), 'sortlink') . _("Stock ID") . '</a>',
                'width' => ' width="5%"'],
            ['id' => 's' . Sesha::SORT_NAME,
                'class' => $sortby == Sesha::SORT_NAME ? ' class="' . $sortdirclass . '"' : '',
                'link' => Horde::link($baseurl->copy()->add('sortby', Sesha::SORT_NAME), _("Sort by item name"), 'sortlink') . _("Item Name") . '</a>',
                'width' => ''],
        ];
        foreach ($this->shownProperties as $property) {
            $column_headers[] = [
                'id' => 'sp' . $property->property_id,
                'class' => $sortby == 'p' . $property->property_id ? ' class="' . $sortdirclass . '"' : '',
                'link' => Horde::link($baseurl->copy()->add('sortby', 'p' . $property->property_id), sprintf(_("Sort by %s"), htmlspecialchars($property->property)), 'sortlink') . htmlspecialchars($property->property) . '</a>',
                'width' => '',
            ];
        }
        $column_headers[] = [
            'id' => 's' . Sesha::SORT_NOTE,
            'class' => $sortby == Sesha::SORT_NOTE ? ' class="' . $sortdirclass . '"' : '',
            'link' => Horde::link($baseurl->copy()->add('sortby', Sesha::SORT_NOTE), _("Sort by note"), 'sortlink') . _("Note") . '</a>',
            'width' => '',
        ];
        return $column_headers;
    }

    /**
     * Returns the list of property objects to display.
     */
    protected function properties($propertyIds = [])
    {
        if (empty($propertyIds)) {
            /* The driver understands an empty filter as "all" but if none are
             * selected, we want none. */
            return [];
        }
        try {
            return $GLOBALS['injector']
                ->getInstance('Sesha_Factory_Driver')
                ->create()
                ->getProperties($propertyIds);
        } catch (Sesha_Exception $e) {
            return [];
        }
    }

    /**
     * Returns the items which match the category or search criteria.
     */
    protected function stock($filters = [])
    {
        $driver = $GLOBALS['injector']
            ->getInstance('Sesha_Factory_Driver')
            ->create();

        // Get the inventory
        $stock = $driver->findStock($filters);
        $isAdminEdit = Sesha::isAdmin(Horde_Perms::EDIT);
        /**
         * ARCHITECTURE VIOLATION: Using deprecated Horde::img()
         * @deprecated Use Horde_Themes_Image::tag() instead
         * @see Horde_Deprecated::img()
         */
        $itemEditImg = Horde::img('edit.png', _("Edit Item"));
        $isAdminDelete = Sesha::isAdmin(Horde_Perms::DELETE);
        /**
         * ARCHITECTURE VIOLATION: Using deprecated Horde::img()
         * @deprecated Use Horde_Themes_Image::tag() instead
         * @see Horde_Deprecated::img()
         */
        $adminDeleteImg = Horde::img('delete.png', _("Delete Item"));
        $stock_url = Horde::url('stock.php');
        $items = [];

        foreach ($stock as $item) {
            $url = $stock_url->add('stock_id', $item->stock_id);
            $columns = [];

            // icons
            $icons = '';
            if ($isAdminEdit) {
                $icons .= $url->copy()
                    ->add('actionId', 'update_stock')
                    ->link(['title' => _("Edit Item")])
                    . $itemEditImg . '</a>';
            }
            if ($isAdminDelete) {
                $icons .= $url->copy()
                    ->add('actionId', 'remove_stock')
                    ->link(['title' => _("Delete Item")])
                    . $adminDeleteImg . '</a>';
            }
            $columns[] = ['class' => ' class="nowrap"',
                'column' => $icons];

            // stock_id
            $columns[] = [
                'class' => '',
                'column' => $url->copy()
                    ->add('actionId', 'view_stock')
                    ->link(['title' => _("View Item")])
                    . htmlspecialchars($item->stock_id) . '</a>'];

            // name
            $columns[] = [
                'class' => '',
                'column' => $url->copy()
                    ->add('actionId', 'view_stock')
                    ->link(['title' => _("View Item")])
                    . htmlspecialchars($item->stock_name) . '</a>'];

            // properties
            foreach ($this->shownProperties as $property) {
                $value = $item->getValue($property);
                $columns[] = [
                    'class' => '',
                    'column' => $value
                        ? htmlspecialchars($value->getDataValue())
                        : '&nbsp;'];
            }

            // note
            $columns[] = [
                'class' => '',
                'column' => $item->note
                    ? htmlspecialchars($item->note)
                    : '&nbsp;'];

            $items[] = ['columns' => $columns];
        }

        return $items;
    }
}
