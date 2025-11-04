<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Emitters;

use MediaWiki\Extension\PageDescriptions\ExportedPagePropKeys;
use MediaWiki\Extension\PageDescriptions\PageSummaryData;
use MediaWiki\Extension\PageDescriptions\PageThumbnail;
use MediaWiki\Page\PageIdentity;
use MediaWiki\Page\PageProps;
use MediaWiki\Search\SearchResultThumbnailProvider;
use RepoGroup;

final class SearchHandler implements
    \MediaWiki\Search\Hook\SearchResultProvideThumbnailHook
{
	public function __construct(
		private readonly SearchResultThumbnailProvider $thumbnailProvider,
		private readonly PageProps $pageProps,
		private readonly RepoGroup $repoGroup
	) { }

	/**
     * Provides thumbnails from Extension:OpenGraphMeta.
     *
	 * @param array<string,PageIdentity> $pageIdentities Array (string=>PageIdentity) where key is pageId
	 * @param array &$thumbnails Output array (string=>SearchResultThumbnail|null) where key
	 *   is pageId and value is either a valid SearchResultThumbnail for given page or null
	 * @param int|null $size size of thumbnail height and width in points
	 */
	public function onSearchResultProvideThumbnail( array $pageIdentities, &$thumbnails, ?int $size = null ) {
		$thumbnails ??= [];

        // Filter out file pages
        $pageIdentities = array_filter(
            $pageIdentities,
            fn ( $pageIdentity ) => $pageIdentity->getNamespace() !== NS_FILE
        );

        // Filter out pages that might've been provided thumbnails for by other extensions
        $pageIdentities = array_filter(
            $pageIdentities,
            fn ( $key ) => !isset( $thumbnails[$key] ),
            ARRAY_FILTER_USE_KEY
        );

        // Fetch thumbnail keys from page properties
		$thumbKeys = $this->pageProps->getProperties(
			$pageIdentities,
			[
				ExportedPagePropKeys::SEARCH_THUMB->value,
                ExportedPagePropKeys::MAIN_THUMB->value,
            ]
		);
		foreach ( $pageIdentities as $strPageId => $pageIdentity ) {
			$propValues = ( $thumbKeys[$pageIdentity->getId()] ?? [] );
            $thumbKey = $propValues[ExportedPagePropKeys::SEARCH_THUMB->value]
				?? $propValues[ExportedPagePropKeys::MAIN_THUMB->value]
				?? null;

            $thumbFile = $thumbKey ? $this->repoGroup->findFile( $thumbKey ) : null;
			if ( !$thumbFile ) {
				continue;
			}

			$thumbnail = $this->thumbnailProvider->buildSearchResultThumbnailFromFile( $thumbFile, $size );
			if ( $thumbnail ) {
				$thumbnails[$strPageId] = $thumbnail;
			}
		}
    }
}
