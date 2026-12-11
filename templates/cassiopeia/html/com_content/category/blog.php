<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_content
 *
 * @copyright   (C) 2006 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\AfterDisplayEvent;
use Joomla\CMS\Event\Content\AfterTitleEvent;
use Joomla\CMS\Event\Content\BeforeDisplayEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\DispatcherInterface;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$params = $this->params;

$numLeading = (int) $params->def('num_leading_articles', 1);
$numIntro   = (int) $params->def('num_intro_articles', 4);
$numLinks   = (int) $params->def('num_links', 4);
$numItems   = $numLeading + $numIntro + $numLinks;

$blogClass = $params->get('blog_class', '');

if ((int) $params->get('num_columns') > 1) {
    $blogClass .= (int) $params->get('multi_column_order', 0) === 0 ? ' masonry-' : ' columns-';
    $blogClass .= (int) $params->get('num_columns');
}

// Retrieve articles separately for each child category, using Joomla's Category model.
$sourceModel = $this->getModel();
$dispatcher  = Factory::getContainer()->get(DispatcherInterface::class);

PluginHelper::importPlugin('content', null, true, $dispatcher);

?>

<div class="com-content-category-blog blog">

    <?php foreach ($this->category->getChildren() as $child) : ?>
        <?php
        $childModel = Factory::getApplication()->bootComponent('com_content')
            ->getMVCFactory()->createModel('Category', 'Site', ['ignore_request' => true]);

        $childModel->setState('category.id', (int) $child->id);
        $childModel->setState('params', $sourceModel->getState('params'));
        $childModel->setState('list.limit', $numItems);
        $childModel->setState('list.start', 0);
        $childModel->setState('list.links', $numLinks);

        foreach ([
            'filter.published',
            'filter.access',
            'filter.language',
            'filter.featured',
            'list.direction',
            'list.filter',
            'filter.tag',
            'filter.author_id',
            'filter.author_id.include',
        ] as $state) {
            $childModel->setState($state, $sourceModel->getState($state));
        }

        // Each section displays articles directly assigned to this child category.
        $childModel->setState('filter.subcategories', false);
        $childModel->setState('filter.max_category_levels', 0);

        $childItems = $numItems ? $childModel->getItems() : [];

        if ($childItems === false) {
            $childItems = [];
        }

        // Prepare the articles in the same way as Joomla's Category view.
        foreach ($childItems as $item) {
            $item->slug = $item->alias ? ($item->id . ':' . $item->alias) : $item->id;

            // No link for ROOT category.
            if ($item->parent_alias === 'root') {
                $item->parent_id = null;
            }

            $item->event = new \stdClass();

            if (!isset($item->text)) {
                $item->text = $item->introtext;
            }

            $contentEventArguments = [
                'context' => 'com_content.category',
                'subject' => $item,
                'params'  => $item->params,
                'page'    => 0,
            ];

            $dispatcher->dispatch(
                'onContentPrepare',
                new ContentPrepareEvent('onContentPrepare', $contentEventArguments)
            );

            $item->introtext = $item->text;

            $contentEvents = [
                'afterDisplayTitle'    => new AfterTitleEvent('onContentAfterTitle', $contentEventArguments),
                'beforeDisplayContent' => new BeforeDisplayEvent('onContentBeforeDisplay', $contentEventArguments),
                'afterDisplayContent'  => new AfterDisplayEvent('onContentAfterDisplay', $contentEventArguments),
            ];

            foreach ($contentEvents as $resultKey => $event) {
                $results = $dispatcher->dispatch($event->getName(), $event)->getArgument('result', []);

                $item->event->{$resultKey} = trim(implode("\n", $results));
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
