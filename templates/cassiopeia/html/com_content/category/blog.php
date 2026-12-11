<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_content
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/** @var \\Joomla\\Component\\Content\\Site\\View\\Category\\HtmlView $this */

?>

<div class="com-content-category-blog blog">

    <?php foreach ($this->category->getChildren() as $child) : ?>

        <section class="com-content-category-blog__child">

            <h2><?php echo $this->escape($child->title); ?></h2>

            <?php if ($child->description) : ?>
                <div class="category-desc">
                    <?php echo $child->description; ?>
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
