<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_content
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\\CMS\\HTML\\HTMLHelper;
use Joomla\\CMS\\Layout\\LayoutHelper;

/** @var \\Joomla\\Component\\Content\\Site\\View\\Category\\HtmlView $this */

$params = $this->params;

?>

<div class="com-content-category-blog blog">

    <?php foreach ($this->category->getChildren() as $child) : ?>

        <section class="com-content-category-blog__child">

            <h2><?php echo $this->escape($child->title); ?></h2>

            <?php if (
                ($params->get('show_description') && $child->description)
                || ($params->get('show_description_image') && $child->getParams()->get('image'))
            ) : ?>
                <div class="category-desc clearfix">

                    <?php if ($params->get('show_description_image') && $child->getParams()->get('image')) : ?>
                        <?php echo LayoutHelper::render(
                            'joomla.html.image',
                            [
                                'src' => $child->getParams()->get('image'),
                                'alt' => empty($child->getParams()->get('image_alt')) && empty($child->getParams()->get('image_alt_empty'))
                                    ? false
                                    : $child->getParams()->get('image_alt'),
                            ]
                        ); ?>
                    <?php endif; ?>

                    <?php if ($params->get('show_description') && $child->description) : ?>
                        <?php echo HTMLHelper::_('content.prepare', $child->description, '', 'com_content.category'); ?>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <div class="com-content-category-blog__items blog-items">

                <?php foreach ($this->items as $item) : ?>
                    <?php if ((int) $item->catid !== (int) $child->id) : ?>
                        <?php continue; ?>
                    <?php endif; ?>

                    <div class="com-content-category-blog__item blog-item">
                        <?php
                        $this->item = $item;
                        echo $this->loadTemplate('item');
                        ?>
                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endforeach; ?>

</div>
