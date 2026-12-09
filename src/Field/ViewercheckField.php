<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace BlackBrix\Plugin\Content\Blackbrixpdfviewer\Field;
defined('_JEXEC') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
final class ViewercheckField extends FormField
{
    protected $type = 'Viewercheck';
    protected function getInput(): string
    {
        $dir = trim((string)$this->form->getValue('directory','params','media/pdfjs/'), '/');
        $valid = preg_match('~^[a-zA-Z0-9_.-]+(?:/[a-zA-Z0-9_.-]+)*$~D',$dir) && !array_intersect(explode('/',$dir),['.','..']);
        $ok = $valid && is_file(JPATH_ROOT.'/'.$dir.'/web/viewer.html');
        return '<span class="'.($ok?'text-success':'text-danger').'">'.Text::_($ok?'PLG_BBP_FOUND':'PLG_BBP_MISSING').'</span>';
    }
}
