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
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\DispatcherInterface;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$app        = Factory::getApplication();
$dispatcher = $this->getDispatcher();

// Keep the normal Category Blog category selection, but use its direct children as
// the sections displayed on this page.
$children = $this->category->getChildren();
$user     = $this->getCurrentUser();
$groups   = $user->getAuthorisedViewLevels();
$params   = $this->params;

// The child category descriptions use the same content plugin events as the
// normal category description.
PluginHelper::importPlugin('content', null, true, $dispatcher);

$htag = $params->get('show_page_heading') ? 'h2' : 'h1';

?>
<div class="com-content-category-blog blog">
    <?php if ($params->get('show_page_heading')) : ?>
        <div class="page-header">
            <h1><?php echo $this->escape($params->get('page_heading')); ?></h1>
        </div>
    <?php endif; ?>

    <?php if ($children) : ?>
        <?php foreach ($children as $child) : ?>
            <?php
            // Skip child categories which the current user is not allowed to view.
            if (!in_array($child->access, $groups)) {
                continue;
            }

            // Prepare the child category description and its content plugin events.
            $child->text = $child->description;

            $categoryEventArguments = [
                'context' => 'com_content.categories',
                'subject' => $child,
                'params'  => $params,
                'page'    => 0,
            ];

            $dispatcher->dispatch(
                'onContentPrepare',
                new ContentPrepareEvent('onContentPrepare', $categoryEventArguments)
            );

            $childDescription = $child->text;

            $results = $dispatcher->dispatch(
                'onContentAfterTitle',
                new AfterTitleEvent('onContentAfterTitle', $categoryEventArguments)
            )->getArgument('result', []);

            $childAfterDisplayTitle = trim(implode("\n", $results));

            $results = $dispatcher->dispatch(
                'onContentBeforeDisplay',
                new BeforeDisplayEvent('onContentBeforeDisplay', $categoryEventArguments)
            )->getArgument('result', []);

            $childBeforeDisplayContent = trim(implode("\n", $results));

            $results = $dispatcher->dispatch(
                'onContentAfterDisplay',
                new AfterDisplayEvent('onContentAfterDisplay', $categoryEventArguments)
            )->getArgument('result', []);

            $childAfterDisplayContent = trim(implode("\n", $results));

            // Build a fresh Category model for this child so the core article
            // query applies the normal Category Blog filters and ordering.
            $model = $app->bootComponent('com_content')->getMVCFactory()
                ->createModel('Category', 'Site', ['ignore_request' => true]);

            $model->setState('category.id', $child->id);
            $model->setState('params', $app->getParams());
            $model->setState('filter.published', $user->authorise('core.edit.state', 'com_content.category.' . $child->id)
                || $user->authorise('core.edit', 'com_content.category.' . $child->id) ? [0, 1] : 1);
            $model->setState('filter.access', !$params->get('show_noauth'));
            $model->setState('filter.language', \Joomla\CMS\Language\Multilanguage::isEnabled());
            $model->setState('filter.featured', $params->get('show_featured'));
            $model->setState('list.ordering', 'a.ordering');
            $model->setState('list.direction', 'ASC');
            $model->setState('list.start', 0);
            $model->setState(
                'list.limit',
                (int) $params->get('num_leading_articles', 1)
                    + (int) $params->get('num_intro_articles', 4)
                    + (int) $params->get('num_links', 4)
            );
            $model->setState('list.links', (int) $params->get('num_links', 4));
            $model->setState('list.filter', '');
            $model->setState('filter.tag', 0);

            $authorFilteringType = (int) $params->get('list_author_filtering_type', 1);

            if ($authorFilteringType === 2) {
                $model->setState('filter.author_id', [(int) $user->id]);
                $model->setState('filter.author_id.include', true);
            } else {
                $model->setState('filter.author_id', (array) $params->get('list_author', []));
                $model->setState('filter.author_id.include', (bool) $authorFilteringType);
            }

            $showSubcategories = $params->get('show_subcategory_content', '0');

            if ($showSubcategories) {
                $model->setState('filter.max_category_levels', $showSubcategories);
                $model->setState('filter.subcategories', true);
            }

            $model->setState('view.layout', 'blog');

            $items = $model->getItems();

            // Prepare articles exactly as the Category Blog view does before
            // passing them to blog_item.php.
            foreach ($items as $item) {
                $item->slug = $item->alias ? ($item->id . ':' . $item->alias) : $item->id;

                if ($item->parent_alias === 'root') {
                    $item->parent_id = null;
                }

                $item->event = new \stdClass();

                if (!isset($item->text)) {
                    $item->text = $item->introtext;
                }

                $articleEventArguments = [
                    'context' => 'com_content.category',
                    'subject' => $item,
                    'params'  => $item->params,
                    'page'    => 0,
                ];

                $dispatcher->dispatch(
                    'onContentPrepare',
                    new ContentPrepareEvent('onContentPrepare', $articleEventArguments)
                );

                $item->introtext = $item->text;

                $contentEvents = [
                    'afterDisplayTitle'    => new AfterTitleEvent('onContentAfterTitle', $articleEventArguments),
                    'beforeDisplayContent' => new BeforeDisplayEvent('onContentBeforeDisplay', $articleEventArguments),
                    'afterDisplayContent'  => new AfterDisplayEvent('onContentAfterDisplay', $articleEventArguments),
                ];

                foreach ($contentEvents as $resultKey => $event) {
                    $results = $dispatcher->dispatch($event->getName(), $event)->getArgument('result', []);
                    $item->event->{$resultKey} = trim(implode("\n", $results));
                }
            }

            // Split the articles using the normal leading, intro and link counts.
            $numLeading = (int) $params->def('num_leading_articles', 1);
            $numIntro   = (int) $params->def('num_intro_articles', 4);
            $numLinks   = (int) $params->def('num_links', 4);

            $leadItems  = array_slice($items, 0, $numLeading);
            $introItems = array_slice($items, $numLeading, $numIntro);
            $linkItems  = array_slice($items, $numLeading + $numIntro, $numLinks);
            ?>

            <section class="com-content-category-blog__child">
                <?php if ($params->get('show_category_title', 1)) : ?>
                    <h2><?php echo $this->escape($child->title); ?></h2>
                <?php endif; ?>

                <?php echo $childAfterDisplayTitle; ?>

                <?php if (
                    $childBeforeDisplayContent
                    || $childAfterDisplayContent
                    || $params->get('show_description', 1)
                    || $params->def('show_description_image', 1)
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
                        <?php echo $childBeforeDisplayContent; ?>
                        <?php if ($params->get('show_description') && $childDescription) : ?>
                            <?php echo HTMLHelper::_('content.prepare', $childDescription, '', 'com_content.category'); ?>
                        <?php endif; ?>
                        <?php echo $childAfterDisplayContent; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($items)) : ?>
                    <?php if ($params->get('show_no_articles', 1)) : ?>
                        <div class="alert alert-info">
                            <span class="icon-info-circle" aria-hidden="true"></span>
                            <span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
                            <?php echo Text::_('COM_CONTENT_NO_ARTICLES'); ?>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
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
                        <?php $blogClass = $params->get('blog_class', ''); ?>
                        <?php if ((int) $params->get('num_columns') > 1) : ?>
                            <?php $blogClass .= (int) $params->get('multi_column_order', 0) === 0 ? ' masonry-' : ' columns-'; ?>
                            <?php $blogClass .= (int) $params->get('num_columns'); ?>
                        <?php endif; ?>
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
                            <ol class="com-content-blog__links">
                                <?php foreach ($linkItems as $item) : ?>
                                    <li class="com-content-blog__link">
                                        <a href="<?php echo \Joomla\CMS\Router\Route::_(
                                            \Joomla\Component\Content\Site\Helper\RouteHelper::getArticleRoute(
                                                $item->slug,
                                                $item->catid,
                                                $item->language
                                            )
                                        ); ?>">
                                            <?php echo $this->escape($item->title); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php elseif ($params->get('show_no_articles', 1)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span>
            <span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
            <?php echo Text::_('COM_CONTENT_NO_ARTICLES'); ?>
        </div>
    <?php endif; ?>

    <?php if ($this->category->getParams()->get('access-create')) : ?>
        <?php echo HTMLHelper::_('contenticon.create', $this->category, $this->category->params); ?>
    <?php endif; ?>
</div>
