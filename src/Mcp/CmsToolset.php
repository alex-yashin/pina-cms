<?php

namespace PinaCMS\Mcp;

use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\ToolRegistry;
use Pina\Mcp\Tools\AbstractCollectionTool;
use Pina\Mcp\Tools\CreateRecordTool;
use Pina\Mcp\Tools\GetRecordTool;
use Pina\Mcp\Tools\LookupTool;
use Pina\Mcp\Tools\SearchCollectionTool;
use Pina\Mcp\Tools\UpdateRecordTool;
use Pina\Types\EnabledType;
use PinaCMS\Collections\ArticleCollection;
use PinaCMS\Collections\FeedCollection;
use PinaCMS\Types\FeedType;

use function Pina\__;

/**
 * Инструменты MCP для статей и лент CMS
 */
class CmsToolset
{
    private const RESOURCE_ARTICLES = 'articles';
    private const RESOURCE_FEEDS = 'feeds';

    public function register(ToolRegistry $registry): void
    {
        $this->registerFeeds($registry);
        $this->registerArticles($registry);
    }

    private function registerFeeds(ToolRegistry $registry): void
    {
        $feeds = new CollectionResourceDto(FeedCollection::class, self::RESOURCE_FEEDS, 'feeds/:id');
        $feedId = __('ID ленты (см. list_feeds или search_feeds)');

        $registry
            ->add(new LookupTool('list_feeds', __('Ленты'), __('Справочник лент (категорий статей): ID и наименование.'), self::RESOURCE_FEEDS, FeedType::class))
            ->add(new SearchCollectionTool('search_feeds', __('Поиск лент'), __('Ищет ленты (категории статей).'), $feeds, (new InputSchemaBuilder())
                ->string('search', __('Поиск по наименованию и slug'))
                ->enum('enabled', EnabledType::class, __('Активность'))))
            ->add(new GetRecordTool('get_feed', __('Лента'), __('Возвращает все поля ленты.'), $feeds, $feedId))
            ->add(new CreateRecordTool('create_feed', __('Создать ленту'), __('Создает ленту (категорию статей). Slug формируется из наименования, если не задан.'), $feeds, $this->makeFeedFields(new InputSchemaBuilder(), true)))
            ->add(new UpdateRecordTool('update_feed', __('Изменить ленту'), __('Изменяет только переданные поля ленты. Смена slug меняет адрес ленты на сайте.'), $feeds, $this->makeFeedFields($this->makeIdInput($feedId), false)));
    }

    private function registerArticles(ToolRegistry $registry): void
    {
        $articles = new CollectionResourceDto(ArticleCollection::class, self::RESOURCE_ARTICLES, 'articles/:id');
        $articleId = __('ID статьи (см. search_articles)');

        $registry
            ->add(new SearchCollectionTool('search_articles', __('Поиск статей'), __('Ищет статьи (посты блога), новые первыми. Длинные поля сокращены, полный текст - в get_article.'), $articles, (new InputSchemaBuilder())
                ->string('search', __('Поиск по наименованию, slug и тексту'))
                ->integer('feed_id', __('ID ленты (см. list_feeds)'))
                ->enum('enabled', EnabledType::class, __('Активность'))))
            ->add(new GetRecordTool('get_article', __('Статья'), __('Возвращает все поля статьи, включая полный текст HTML.'), $articles, $articleId))
            ->add(new CreateRecordTool('create_article', __('Создать статью'), __('Создает статью. Slug формируется из наименования, если не задан; дата публикации по умолчанию - момент создания.'), $articles, $this->makeArticleFields(new InputSchemaBuilder(), true)))
            ->add(new UpdateRecordTool('update_article', __('Изменить статью'), __('Изменяет только переданные поля статьи. Смена slug или ленты меняет адрес статьи на сайте.'), $articles, $this->makeArticleFields($this->makeIdInput($articleId), false)));
    }

    private function makeFeedFields(InputSchemaBuilder $input, bool $isCreation): InputSchemaBuilder
    {
        return $input
            ->string('title', __('Наименование'), $isCreation)
            ->string('slug', __('Slug - часть адреса страницы (латиница, цифры, дефис)'))
            ->enum('enabled', EnabledType::class, __('Активность; по умолчанию Y'));
    }

    private function makeArticleFields(InputSchemaBuilder $input, bool $isCreation): InputSchemaBuilder
    {
        return $input
            ->string('title', __('Наименование'), $isCreation)
            ->string('text', __('Текст статьи в HTML'), $isCreation)
            ->integer('feed_id', __('ID ленты (см. list_feeds)'))
            ->string('slug', __('Slug - часть адреса страницы (латиница, цифры, дефис)'))
            ->enum('enabled', EnabledType::class, __('Активность; по умолчанию Y'))
            ->string('published_at', __('Дата публикации в формате ГГГГ-ММ-ДД ЧЧ:ММ:СС; статья не видна на сайте до этой даты'));
    }

    private function makeIdInput(string $description): InputSchemaBuilder
    {
        return (new InputSchemaBuilder())->string(AbstractCollectionTool::ID_ARGUMENT, $description, true);
    }
}
