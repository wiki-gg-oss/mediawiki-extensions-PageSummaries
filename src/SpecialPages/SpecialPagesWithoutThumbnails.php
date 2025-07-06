<?php
namespace MediaWiki\Extension\PageDescriptions\SpecialPages;

use MediaWiki\Extension\PageDescriptions\PageThumbnail;
use MediaWiki\MainConfigNames;
use MediaWiki\SpecialPage\QueryPage;
use MediaWiki\Title\Title;
use Skin;
use stdClass;
use Wikimedia\Rdbms\IConnectionProvider;

class SpecialPagesWithoutThumbnails extends QueryPage {
	public function __construct( IConnectionProvider $dbProvider ) {
		parent::__construct( 'PagesWithoutThumbnails' );
		$this->setDatabaseProvider( $dbProvider );
	}

	public function isExpensive() {
		return true;
	}

	public function isSyndicated() {
		return false;
	}

	public function isCacheable() {
		return true;
	}

	protected function sortDescending() {
		return false;
	}

	protected function getOrderFields() {
		return [ 'title' ];
	}

	public function getQueryInfo() {
		$joinConds['page_props'] = [ 'LEFT JOIN', [ 'page_id = pp_page', 'pp_propname' => 'expectunusedtemplate' ] ];
		return [
			'tables' => [ 'page', 'page_props' ],
			'fields' => [
				'namespace' => 'page_namespace',
				'title' => 'page_title',
			],
			'conds' => [
				'page_namespace' => $this->getConfig()->get( MainConfigNames::ContentNamespaces ),
				'page_is_redirect' => 0,
				'pp_page' => null,
			],
			'join_conds' => [
				'page_props' => [ 'LEFT JOIN', [ 'page_id = pp_page',
					'pp_propname' => [ PageThumbnail::PAGEPROPS_DATA_KEY, 'page_image_free' ] ] ],
			],
		];
	}

	public function preprocessResults( $db, $res ) {
		$this->executeLBFromResultWrapper( $res );
	}

	/**
	 * @param Skin $skin
	 * @param stdClass $result Result row
	 * @return string
	 */
	public function formatResult( $skin, $result ) {
		$title = Title::makeTitle( $result->namespace, $result->title );
		$pageLink = $this->getLinkRenderer()->makeKnownLink( $title );
		return $pageLink;
	}

	protected function getPageHeader() {
		return $this->msg( 'pagedesc-pageswithoutthumbs' )->parseAsBlock();
	}

	protected function getGroupName() {
		return 'maintenance';
	}
}
