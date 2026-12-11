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
use Joomla\Event\DispatcherInterface;

$dispatcher = Factory::getContainer()->get(DispatcherInterface::class);

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */
$this->category->text = $this->category->description;

$contentEventArguments = [
    'context' => $this->category->extension . '.categories',
    'subject' => $this->category,
    'params'  => $this->params,
    'page'    => 0,
];

$dispatcher->dispatch('onContentPrepare', new ContentPrepareEvent('onContentPrepare', $contentEventArguments));

$this->category->description = $this->category->text;

$results = $dispatcher->dispatch(
    'onContentAfterTitle',
    new AfterTitleEvent('onContentAfterTitle', $contentEventArguments)
)->getArgument('result', []);

$afterDisplayTitle = trim(implode("\n", $results));

$results = $dispatcher->dispatch(
    'onContentBeforeDisplay',
    new BeforeDisplayEvent('onContentBeforeDisplay', $contentEventArguments)
)->getArgument('result', []);

$beforeDisplayContent = trim(implode("\n", $results));

$results = $dispatcher->dispatch(
    'onContentAfterDisplay',
    new AfterDisplayEvent('onContentAfterDisplay', $contentEventArguments)
)->getArgument('result', []);

$afterDisplayContent = trim(implode("\n", $results));

$htag    = $this->params->get('show_page_heading') ? 'h2' : 'h1';

?>
<div class="com-content-category-blog blog">
    <?php if ($this->params->get('show_page_heading')) : ?>
        <div class="page-header">
            <h1> <?php echo $this->escape($this->params->get('page_heading')); ?> </h1>
        </div>
    <?php endif; ?>

    <?php if ($this->params->get('show_category_title', 1)) : ?>
    <<?php echo $htag; ?>>
        <?php echo $this->category->title; ?>
    </<?php echo $htag; ?>>
    <?php endif; ?>
    <?php echo $afterDisplayTitle; ?>

    <?php if ($this->params->get('show_cat_tags', 1) && !empty($this->category->tags->itemTags)) : ?>
        <?php $this->category->tagLayout = new FileLayout('joomla.content.tags'); ?>
        <?php echo $this->category->tagLayout->render($this->category->tags->itemTags); ?>
    <?php endif; ?>

    <?php if ($beforeDisplayContent || $afterDisplayContent || $this->params->get('show_description', 1) || $this->params->def('show_description_image', 1)) : ?>
        <div class="category-desc clearfix">
            <?php if ($this->params->get('show_description_image') && $this->category->getParams()->get('image')) : ?>
                <?php echo LayoutHelper::render(
                    'joomla.html.image',
                    [
                        'src' => $this->category->getParams()->get('image'),
                        'alt' => empty($this->category->getParams()->get('image_alt')) && empty($this->category->getParams()->get('image_alt_empty')) ? false : $this->category->getParams()->get('image_alt'),
                    ]
                ); ?>
            <?php endif; ?>
            <?php echo $beforeDisplayContent; ?>
            <?php if ($this->params->get('show_description') && $this->category->description) : ?>
                <?php echo HTMLHelper::_('content.prepare', $this->category->description, '', 'com_content.category'); ?>
            <?php endif; ?>
            <?php echo $afterDisplayContent; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($this->lead_items) && empty($this->link_items) && empty($this->intro_items)) : ?>
        <?php if ($this->params->get('show_no_articles', 1)) : ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
                    <?php echo Text::_('COM_CONTENT_NO_ARTICLES'); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($this->lead_items)) : ?>
        <div class="com-content-category-blog__items blog-items items-leading <?php echo $this->params->get('blog_class_leading'); ?>">
            <?php foreach ($this->lead_items as &$item) : ?>
                <div class="com-content-category-blog__item blog-item">
                    <?php
                    $this->item = &$item;
                    echo $this->loadTemplate('item');
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($this->intro_items)) : ?>
        <?php $blogClass = $this->params->get('blog_class', ''); ?>
        <?php if ((int) $this->params->get('num_columns') > 1) : ?>
            <?php $blogClass .= (int) $this->params->get('multi_column_order', 0) === 0 ? ' masonry-' : ' columns-'; ?>
            <?php $blogClass .= (int) $this->params->get('num_columns'); ?>
        <?php endif; ?>
        <div class="com-content-category-blog__items blog-items <?php echo $blogClass; ?>">
        <?php foreach ($this->intro_items as $key => &$item) : ?>
            <div class="com-content-category-blog__item blog-item">
                    <?php
                    $this->item = & $item;
                    echo $this->loadTemplate('item');
                    ?>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($this->link_items)) : ?>
        <div class="items-more">
            <?php echo $this->loadTemplate('links'); ?>
        </div>
    <?php endif; ?>

    <?php
    // Get the immediate child categories and the information needed to render them.
    // Keeping this setup here makes the whole addition self-contained and easy to copy.
    $children = $this->category->getChildren();
    $user     = $this->getCurrentUser();
    $groups   = $user->getAuthorisedViewLevels();
    $params   = $this->params;
    $app      = Factory::getApplication();
    ?>

    <?php if ($children && $this->maxLevel) : ?>
        <section class="com-content-category-blog__children cat-children">
            <?php
            // Render each child as its own small Category Blog section.
            foreach ($children as $child) :
                // Do not expose categories the current visitor is not allowed to access.
                if (!in_array($child->access, $groups)) {
                    continue;
                }

                // Prepare the child category description and run the same content
                // plugin events that Joomla runs for a normal category description.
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

                // Create a separate Category model for this child. This keeps its
                // article query independent of the parent and of the other children.
                $model = $app->bootComponent('com_content')->getMVCFactory()
                    ->createModel('Category', 'Site', ['ignore_request' => true]);

                // Apply the menu item's normal Category Blog options and filters.
                $model->setState('category.id', $child->id);
                $model->setState('params', $app->getParams());
                $model->setState(
                    'filter.published',
                    $user->authorise('core.edit.state', 'com_content.category.' . $child->id)
                        || $user->authorise('core.edit', 'com_content.category.' . $child->id) ? [0, 1] : 1
                );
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

                // Respect the configured author filter, including the option to
                // show only articles written by the currently logged-in user.
                $authorFilteringType = (int) $params->get('list_author_filtering_type', 1);

                if ($authorFilteringType === 2) {
                    $model->setState('filter.author_id', [(int) $user->id]);
                    $model->setState('filter.author_id.include', true);
                } else {
                    $model->setState('filter.author_id', (array) $params->get('list_author', []));
                    $model->setState('filter.author_id.include', (bool) $authorFilteringType);
                }

                // If the menu item is configured to include articles from deeper
                // descendants, pass that setting through to the child query as well.
                $showSubcategories = $params->get('show_subcategory_content', '0');

                if ($showSubcategories) {
                    $model->setState('filter.max_category_levels', $showSubcategories);
                    $model->setState('filter.subcategories', true);
                }

                $model->setState('view.layout', 'blog');

                // Retrieve the articles for this child category.
                $items = $model->getItems();

                if ($items === false) {
                    $items = [];
                }

                // Prepare each article and its plugin events so the existing Joomla
                // blog_item.php layout can render it in the usual way.
                foreach ($items as $item) {
                    $item->slug = $item->alias ? ($item->id . ':' . $item->alias) : $item->id;

                    // ROOT has no parent article route segment.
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

                    // Store the output of the standard article display events on
                    // the item, where the existing item layout expects to find it.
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

                // Split this child's articles into the same leading, intro and
                // links groups used by Joomla's standard Category Blog layout.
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

                    <?php
                    // Display plugin output around the category title and description.
                    echo $childAfterDisplayTitle;
                    ?>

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
        </section>
    <?php endif; ?>

    <?php // Code to add a link to submit an article. ?>
    <?php if ($this->category->getParams()->get('access-create')) : ?>
        <?php echo HTMLHelper::_('contenticon.create', $this->category, $this->category->params); ?>
    <?php endif; ?>
    <?php if (($this->params->def('show_pagination', 1) == 1 || ($this->params->get('show_pagination') == 2)) && ($this->pagination->pagesTotal > 1)) : ?>
        <div class="com-content-category-blog__navigation w-100">
            <?php if ($this->params->def('show_pagination_results', 1)) : ?>
                <p class="com-content-category-blog__counter counter float-md-end pt-3 pe-2">
                    <?php echo $this->pagination->getPagesCounter(); ?>
                </p>
            <?php endif; ?>
            <div class="com-content-category-blog__pagination">
                <?php echo $this->pagination->getPagesLinks(); ?>
            </div>
        </div>
    <?php endif; ?>
</div>
