<?php

namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Json\JsonUnserializable;
use MediaWiki\Json\JsonUnserializableTrait;
use MediaWiki\Json\JsonUnserializer;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;

class PageSummaryData implements JsonUnserializable {
    use JsonUnserializableTrait;

    private const EXT_DATA_KEY = 'ext_pagesummaries';

	/**
     * Returns (but does not create) a PageSummaryData object for a given ParserOutput or Parser.
	 *
	 * @return self
	 */
	public static function get( Parser|ParserOutput $parser, bool $allowRetrofit = false ): ?PageSummaryData {
        if ( $parser instanceof Parser ) {
            $parserOutput = $parser->getOutput();
        } else {
            $parserOutput = $parser;
        }

        $retval = $parserOutput->getExtensionData( self::EXT_DATA_KEY );
        if ( $retval === null && $allowRetrofit ) {
            $retval = self::createTransientFromPo( $parserOutput );
        }
        return $retval;
	}

	/**
     * Returns (and creates if needed) a PageSummaryData object for a given ParserOutput or Parser.
	 *
	 * @return self
	 */
	public static function getOrCreate( Parser|ParserOutput $parser ): PageSummaryData {
        if ( $parser instanceof Parser ) {
            $parserOutput = $parser->getOutput();
        } else {
            $parserOutput = $parser;
        }

		$retval = $parserOutput->getExtensionData( self::EXT_DATA_KEY );
        if ( $retval === null ) {
            $retval = new PageSummaryData();
            $parserOutput->setExtensionData( self::EXT_DATA_KEY, $retval );
        }
        return $retval;
	}

    private static function createTransientFromPo( ParserOutput $parserOutput ): PageSummaryData {
        $retval = new PageSummaryData();

        // Try to restore the description (from Extension:Description2)
        $retval->setDescription( $parserOutput->getPageProperty( 'description' ) );
        // Try to restore the page thumbnail
        foreach ( [
            // PageSummaries <=1.5
            'thumb',
            // PageImages
            'page_image',
            'page_image_free',
        ] as $possiblePropName ) {
            $pThumb = $parserOutput->getPageProperty( $possiblePropName );
            if ( $pThumb ) {
                $retval->setMainThumbnailName( $pThumb, true );
            }
        }

        return $retval;
    }

    private ?string $description = null;
    private ?string $mainThumbnailName = null;
    private bool $isFallbackThumbnail = false;
    private ?string $searchThumbnailName = null;

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription( ?string $value ): void {
        $value = trim( $value ?? '' );

        if ( empty( $value ) ) {
            $this->description = null;
            return;
        }

        $this->description = $value;
    }

    public function getMainThumbnailName(): ?string {
        return $this->mainThumbnailName;
    }

    public function setMainThumbnailName( string $value, bool $isFallback = false ): bool {
        // Ignore empty values
        if ( empty( $value ) ) {
            return false;
        }

        // Bail if fallback but already set (regardless of status)
        if ( $isFallback && $this->mainThumbnailName ) {
            return false;
        }

        // Bail if not fallback but already set to a non-fallback
        if ( !$isFallback && !$this->isFallbackThumbnail && $this->mainThumbnailName ) {
            return false;
        }

        $this->isFallbackThumbnail = $isFallback;
        $this->mainThumbnailName = $value;

        return true;
    }

    private function doCommonSetFileTitleChecks( Title $value ): bool {
        // Bail if the title is external
        if ( $value->isExternal() ) {
            return false;
        }

        // Bail if target is not a file
        if ( !$value->inNamespaces( NS_FILE, NS_MEDIA ) ) {
            return false;
        }

        // Ensure the target points at a file description page, since Title::exists does not cover media files.
        // We'll do a media check later as a backup.
        if ( $value->inNamespace( NS_MEDIA ) ) {
            $value = Title::makeTitle( NS_FILE, $value->getText() );
        }

        // Bail if the file does not exist
        if ( !$value->exists() ) {
            // File description check failed, but is the media file actually missing? This can happen under some
            // circumstances on the same wiki, but is more common around interwiki files.
            $repoGroup = MediaWikiServices::getInstance()->getRepoGroup();
            if ( !$repoGroup->findFile( $value ) ) {
                return false;
            }
        }

        return true;
    }

    public function setMainThumbnailTitle( Title $value, bool $isFallback = false ): bool {
        if ( $this->doCommonSetFileTitleChecks( $value ) ) {
            return $this->setMainThumbnailName( $value->getText(), $isFallback );
        }
        return false;
    }

    public function getSearchThumbnailName(): ?string {
        return $this->searchThumbnailName ?? $this->mainThumbnailName;
    }

    public function setSearchThumbnailName( string $value ): bool {
        // Ignore empty values
        if ( empty( $value ) ) {
            return false;
        }

        // Bail if already set
        if ( $this->searchThumbnailName ) {
            return false;
        }

        $this->searchThumbnailName = $value;

        return true;
    }

    public function setSearchThumbnailTitle( Title $value ): bool {
        if ( $this->doCommonSetFileTitleChecks( $value ) ) {
            return $this->setSearchThumbnailName( $value->getText() );
        }
        return false;
    }

	protected function toJsonArray(): array {
		return [
			'description' => $this->description,
			'mainThumbnailName' => $this->mainThumbnailName,
			'searchThumbnailName' => $this->searchThumbnailName,
		];
	}
	/**
	 * Reconstructs the object from its serialized form (in cache).
	 *
	 * @param JsonUnserializer $unserializer
	 * @param array $json Array to be unserialized
	 * @return self The constructed object
	 */
	public static function newFromJsonArray( JsonUnserializer $unserializer, array $json ) {
		$obj = new self();
		if ( isset( $json['description'] ) ) {
			$obj->description = $json['description'];
		}
		if ( isset( $json['mainThumbnailName'] ) ) {
			$obj->mainThumbnailName = $json['mainThumbnailName'];
		}
		if ( isset( $json['searchThumbnailName'] ) ) {
			$obj->searchThumbnailName = $json['searchThumbnailName'];
		}
		return $obj;
	}
}