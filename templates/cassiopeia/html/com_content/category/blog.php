<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_content
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$params = $this->params;

$numLeading = (int) $params->def('num_leading_articles', 1);
$numIntro   = (int) $params->def('num_intro_articles', 4);
$numLinks   = (int) $params->def('num_links', 4);

$blogClass = $params->get('blog_class', '');

if ((int) $params->get('num_columns') > 1) {
    $blogClass .= (int) $params->get('multi_column_order', 0) === 0 ? ' masonry-' : ' columns-';
    $blogClass .= (int) $params->get('num_columns');
}

?>

<div class="com-content-category-blog blog">

    <?php foreach ($this->category->getChildren() as $child) : ?>
        <?php
        // Use the articles already retrieved and prepared by Joomla.
        $childItems = [];

        foreach ($this->items as $item) {
            if ((int) $item->catid === (int) $child->id) {
                $childItems[] = $item;
            }
        }

        $leadItems  = array_slice($childItems, 0, $numLeading);
        $introItems = array_slice($childItems, $numLeading, $numIntro);
        $linkItems  = array_slice($childItems, $numLeading + $numIntro, $numLinks);
        ?>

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

            <?php if ($leadItems) : ?>
                <div class="com-content-category-blog__items blog-items items-leading <?php echo $params->get('blog_class_leading'); ?>">
                    <?php foreach ($leadItems as $item) : ?>
                        <div class="com-content-category-blog__item blog-item">
                            <?php
                            $this->item = $item;
                            echo $this->loadTemplate('item');
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($introItems) : ?>
                <div class="com-content-category-blog__items blog-items <?php echo $blogClass; ?>">
                    <?php foreach ($introItems as $item) : ?>
                        <div class="com-content-category-blog__item blog-item">
                            <?php
                            $this->item = $item;
                            echo $this->loadTemplate('item');
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($linkItems) : ?>
                <div class="items-more">
                    <?php
                    $this->link_items = $linkItems;
                    echo $this->loadTemplate('links');
                    ?>
                </div>
            <?php endif; ?>

        </section>

    <?php endforeach; ?>

</div>
