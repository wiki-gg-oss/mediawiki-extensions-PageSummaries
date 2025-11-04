<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Utilities;

use MediaWiki\Config\Config;
use MediaWiki\Context\IContextSource;
use MediaWiki\Extension\PageDescriptions\ExportedPagePropKeys;
use MediaWiki\Extension\PageDescriptions\PageSummary;
use MediaWiki\Extension\PageDescriptions\PageThumbnail;
use MediaWiki\Linker\LinkRenderer;
use MediaWiki\MainConfigNames;
use MediaWiki\Page\PageProps;
use MediaWiki\Title\Title;
use MediaWiki\User\Options\UserOptionsLookup;
use RepoGroup;

final class InfoActionHandler implements
    \MediaWiki\Hook\InfoActionHook
{
	public function __construct(
        private readonly Config $config,
		private readonly LinkRenderer $linkRenderer,
		private readonly PageProps $pageProps,
		private readonly RepoGroup $repoGroup,
        private readonly UserOptionsLookup $userOptionsLookup
	) { }

	/**
	 * @param IContextSource $context Context, used to extract the title of the page
	 * @param array[] &$pageInfo Auxillary information about the page.
	 */
	public function onInfoAction( $context, &$pageInfo ) {
        $title = $context->getTitle();

        if ( !in_array(
            $title->getNamespace(),
            $this->config->get( MainConfigNames::ContentNamespaces )
        ) ) {
            return;
        }

		$props = $this->pageProps->getProperties(
			[ $title ],
			[
                ExportedPagePropKeys::DESCRIPTION->value,
                ExportedPagePropKeys::MAIN_THUMB->value,
                ExportedPagePropKeys::SEARCH_THUMB->value,
            ]
		)[$title->getId()] ?? [];

        $fallbackMessage = $context->msg( 'rightsnone' )->escaped();

        $pageInfo['header-basic'][] = [
            $context->msg( 'pagedesc-info-summary' ),
            $this->addSummary( $context, $props ) ?? $fallbackMessage
        ];
        $pageInfo['header-basic'][] = [
            $context->msg( 'pagedesc-info-thumb' ),
            $this->addThumbnail( $context, $props, ExportedPagePropKeys::MAIN_THUMB->value ) ?? $fallbackMessage
        ];
        $pageInfo['header-basic'][] = [
            $context->msg( 'pagedesc-info-searchthumb' ),
            $this->addThumbnail( $context, $props, ExportedPagePropKeys::SEARCH_THUMB->value )
                ?? $context->msg( 'pagedesc-info-searchthumb-sameasmain' )
        ];
	}

    private function addSummary( IContextSource $context, array $props ): ?string {
		$value = $props[ExportedPagePropKeys::DESCRIPTION->value] ?? null;
        return $value ? htmlentities( $value ) : null;
    }

    private function addThumbnail( IContextSource $context, array $props, string $propName ): ?string {
		$thumbKey = $props[$propName] ?? null;
		if ( !$thumbKey ) {
			return null;
		}

        $thumbTitle = Title::makeTitle( NS_FILE, $thumbKey );
        $thumbFile = $this->repoGroup->findFile( $thumbKey );
        if ( !$thumbFile ) {
            return null;
        }

		$thumbSetting = $this->userOptionsLookup->getOption( $context->getUser(), 'thumbsize' );
		$thumbSize = $this->config->get( MainConfigNames::ThumbLimits )[$thumbSetting];
        // Limit the thumb size at the image's width
        $thumbSize = min( $thumbSize, $thumbFile->getWidth() ?: 9999 );

		$thumb = $thumbFile->transform( [ 'width' => $thumbSize ] );
		if ( !$thumb ) {
			return $this->linkRenderer->makeLink( $thumbTitle );
		}

        // Limit the thumbnail's size to fit available space. This is incredibly a nasty way of doing it.
        return str_replace(
            '<img ',
            '<img style="max-width: 100%" ',
            $thumb->toHtml( [
				'alt' => $thumbTitle->getText(),
				'desc-link' => true,
			] )
		);
    }
}
