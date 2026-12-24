<?php

namespace wcf\system\exporter;

use filebase\data\license\License;
use wcf\data\file\File;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\package\Package;
use wcf\data\user\option\UserOption;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\importer\ImportHandler;
use wcf\system\language\LanguageFactory;
use wcf\system\WCF;
use wcf\util\FileUtil;

/**
 * Exporter for WoltLab Suite 6.3
 *
 * @author  Marcel Werk
 * @copyright   2001-2026 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since 6.3
 */
final class WBB63xExporter extends AbstractExporter
{
    private const REQUIRES_FILE_ACCESS = [
        'com.woltlab.wcf.user.avatar',
        'com.woltlab.wcf.user.coverPhoto',
        'com.woltlab.wcf.user.rank',
        'com.woltlab.wbb.attachment',
        'com.woltlab.wcf.article.attachment',
        'com.woltlab.wcf.conversation.attachment',
        'com.woltlab.wcf.smiley',
        'com.woltlab.wcf.media',
        'com.woltlab.blog.entry.attachment',
        'com.woltlab.gallery.image',
        'com.woltlab.calendar.event.attachment',
        'com.woltlab.filebase.file',
        'com.woltlab.filebase.file.attachment',
    ];

    /**
     * number of the source installation, taken from the table prefix
     */
    private int $dbNo = 0;

    /**
     * boards grouped by the id of their parent board, `0` for the top level
     * @var array<int, list<array<string, mixed>>>
     */
    private array $boardCache = [];

    /**
     * @inheritDoc
     */
    protected $methods = [
        'com.woltlab.wcf.user' => 'Users',
        'com.woltlab.wcf.user.group' => 'UserGroups',
        'com.woltlab.wcf.user.rank' => 'UserRanks',
        'com.woltlab.wcf.user.follower' => 'Followers',
        'com.woltlab.wcf.user.comment' => 'ProfileComments',
        'com.woltlab.wcf.user.comment.response' => 'ProfileCommentResponses',
        'com.woltlab.wcf.user.avatar' => 'UserAvatars',
        'com.woltlab.wcf.user.coverPhoto' => 'UserCoverPhotos',
        'com.woltlab.wcf.user.option' => 'UserOptions',
        'com.woltlab.wcf.conversation.label' => 'ConversationLabels',
        'com.woltlab.wcf.conversation' => 'Conversations',
        'com.woltlab.wcf.conversation.message' => 'ConversationMessages',
        'com.woltlab.wcf.conversation.user' => 'ConversationUsers',
        'com.woltlab.wcf.conversation.attachment' => 'ConversationAttachments',
        'com.woltlab.wbb.board' => 'Boards',
        'com.woltlab.wbb.thread' => 'Threads',
        'com.woltlab.wbb.post' => 'Posts',
        'com.woltlab.wbb.attachment' => 'PostAttachments',
        'com.woltlab.wbb.watchedThread' => 'WatchedThreads',
        'com.woltlab.wbb.poll' => 'Polls',
        'com.woltlab.wbb.poll.option' => 'PollOptions',
        'com.woltlab.wbb.poll.option.vote' => 'PollOptionVotes',
        'com.woltlab.wbb.like' => 'PostLikes',
        'com.woltlab.wcf.label' => 'Labels',
        'com.woltlab.wbb.acl' => 'ACLs',
        'com.woltlab.wcf.smiley.category' => 'SmileyCategories',
        'com.woltlab.wcf.smiley' => 'Smilies',
        'com.woltlab.wcf.page' => 'Pages',
        'com.woltlab.wcf.media.category' => 'MediaCategories',
        'com.woltlab.wcf.media' => 'Media',

        'com.woltlab.wcf.article.category' => 'ArticleCategories',
        'com.woltlab.wcf.article' => 'Articles',
        'com.woltlab.wcf.article.attachment' => 'ArticleAttachments',
        'com.woltlab.wcf.article.comment' => 'ArticleComments',
        'com.woltlab.wcf.article.comment.response' => 'ArticleCommentResponses',

        'com.woltlab.blog.blog' => 'Blogs',
        'com.woltlab.blog.category' => 'BlogCategories',
        'com.woltlab.blog.entry' => 'BlogEntries',
        'com.woltlab.blog.entry.attachment' => 'BlogAttachments',
        'com.woltlab.blog.entry.comment' => 'BlogComments',
        'com.woltlab.blog.entry.comment.response' => 'BlogCommentResponses',
        'com.woltlab.blog.entry.like' => 'BlogEntryLikes',

        'com.woltlab.gallery.category' => 'GalleryCategories',
        'com.woltlab.gallery.album' => 'GalleryAlbums',
        'com.woltlab.gallery.image' => 'GalleryImages',
        'com.woltlab.gallery.image.comment' => 'GalleryComments',
        'com.woltlab.gallery.image.comment.response' => 'GalleryCommentResponses',
        'com.woltlab.gallery.image.like' => 'GalleryImageLikes',
        'com.woltlab.gallery.image.marker' => 'GalleryImageMarkers',

        'com.woltlab.calendar.category' => 'CalendarCategories',
        'com.woltlab.calendar.event' => 'CalendarEvents',
        'com.woltlab.calendar.event.attachment' => 'CalendarAttachments',
        'com.woltlab.calendar.event.date' => 'CalendarEventDates',
        'com.woltlab.calendar.event.date.comment' => 'CalendarEventDateComments',
        'com.woltlab.calendar.event.date.comment.response' => 'CalendarEventDateCommentResponses',
        'com.woltlab.calendar.event.date.participation' => 'CalendarEventDateParticipation',
        'com.woltlab.calendar.event.like' => 'CalendarEventLikes',

        'com.woltlab.filebase.category' => 'FilebaseCategories',
        'com.woltlab.filebase.license' => 'FilebaseLicenses',
        'com.woltlab.filebase.file' => 'FilebaseFiles',
        'com.woltlab.filebase.file.version' => 'FilebaseFileVersions',
        'com.woltlab.filebase.file.comment' => 'FilebaseFileComments',
        'com.woltlab.filebase.file.comment.response' => 'FilebaseFileCommentResponses',
        'com.woltlab.filebase.file.like' => 'FilebaseFileLikes',
        'com.woltlab.filebase.file.version.like' => 'FilebaseFileVersionLikes',
        'com.woltlab.filebase.file.attachment' => 'FilebaseFileAttachments',
        'com.woltlab.filebase.file.version.attachment' => 'FilebaseFileVersionAttachments',
    ];

    /**
     * @inheritDoc
     */
    protected $limits = [
        'com.woltlab.wcf.user' => 100,
        'com.woltlab.wcf.user.avatar' => 100,
        'com.woltlab.wcf.user.coverPhoto' => 100,
        'com.woltlab.wcf.article.attachment' => 100,
        'com.woltlab.wcf.conversation.attachment' => 100,
        'com.woltlab.wbb.thread' => 200,
        'com.woltlab.wbb.attachment' => 100,
        'com.woltlab.wbb.acl' => 50,
        'com.woltlab.blog.entry.attachment' => 100,
        'com.woltlab.gallery.image' => 100,
        'com.woltlab.calendar.event.attachment' => 100,
        'com.woltlab.filebase.file.attachment' => 100,
        'com.woltlab.filebase.file.version.attachment' => 100,
    ];

    #[\Override]
    public function init(): void
    {
        parent::init();

        if (\preg_match('/^wcf(\d+)_$/', $this->databasePrefix, $match) === 1) {
            $this->dbNo = (int)$match[1];
        }

        // fix file system path
        if ($this->fileSystemPath !== '') {
            if (
                !@\file_exists($this->fileSystemPath . 'lib/core.functions.php')
                && @\file_exists($this->fileSystemPath . 'wcf/lib/core.functions.php')
            ) {
                $this->fileSystemPath = $this->fileSystemPath . 'wcf/';
            }
        }
    }

    #[\Override]
    public function getSupportedData(): array
    {
        return [
            'com.woltlab.wcf.user' => [
                'com.woltlab.wcf.user.group',
                'com.woltlab.wcf.user.avatar',
                'com.woltlab.wcf.user.coverPhoto',
                'com.woltlab.wcf.user.option',
                'com.woltlab.wcf.user.comment',
                'com.woltlab.wcf.user.follower',
                'com.woltlab.wcf.user.rank',
            ],
            'com.woltlab.wbb.board' => [
                'com.woltlab.wbb.acl',
                'com.woltlab.wbb.attachment',
                'com.woltlab.wbb.poll',
                'com.woltlab.wbb.watchedThread',
                'com.woltlab.wbb.like',
                'com.woltlab.wcf.label',
            ],
            'com.woltlab.wcf.conversation' => [
                'com.woltlab.wcf.conversation.attachment',
                'com.woltlab.wcf.conversation.label',
            ],
            'com.woltlab.blog.entry' => [
                'com.woltlab.blog.category',
                'com.woltlab.blog.entry.attachment',
                'com.woltlab.blog.entry.comment',
                'com.woltlab.blog.entry.like',
            ],
            'com.woltlab.gallery.image' => [
                'com.woltlab.gallery.category',
                'com.woltlab.gallery.album',
                'com.woltlab.gallery.image.comment',
                'com.woltlab.gallery.image.like',
                'com.woltlab.gallery.image.marker',
            ],
            'com.woltlab.calendar.event' => [
                'com.woltlab.calendar.category',
                'com.woltlab.calendar.event.attachment',
                'com.woltlab.calendar.event.date.comment',
                'com.woltlab.calendar.event.date.participation',
                'com.woltlab.calendar.event.like',
            ],
            'com.woltlab.filebase.file' => [
                'com.woltlab.filebase.category',
                'com.woltlab.filebase.license',
                'com.woltlab.filebase.file.attachment',
                'com.woltlab.filebase.file.comment',
                'com.woltlab.filebase.file.like',
            ],
            'com.woltlab.wcf.article' => [
                'com.woltlab.wcf.article.category',
                'com.woltlab.wcf.article.attachment',
                'com.woltlab.wcf.article.comment',
            ],
            'com.woltlab.wcf.smiley' => [],
            'com.woltlab.wcf.page' => [],
            'com.woltlab.wcf.media' => [
                'com.woltlab.wcf.media.category',
            ],
        ];
    }

    #[\Override]
    public function validateDatabaseAccess(): void
    {
        parent::validateDatabaseAccess();

        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        $version = $this->getPackageVersion('com.woltlab.wcf') ?? '';
        if (Package::compareVersion($version, '6.3.0 dev 1', '<')) {
            throw new \RuntimeException(WCF::getLanguage()->getDynamicVariable(
                'wcf.acp.dataImport.exporter.unsupportedVersion',
                [
                    'version' => $version,
                    'exporter' => WCF::getLanguage()->get(
                        'wcf.acp.dataImport.exporter.com.woltlab.wcf.exporter.wbb4x'
                    ),
                ]
            ));
        }
    }

    #[\Override]
    public function validateFileAccess(): bool
    {
        foreach (self::REQUIRES_FILE_ACCESS as $item) {
            if (!\in_array($item, $this->selectedData, true)) {
                continue;
            }

            if ($this->fileSystemPath === '') {
                return false;
            }

            if (
                !@\file_exists($this->fileSystemPath . 'lib/core.functions.php')
                && !@\file_exists($this->fileSystemPath . 'wcf/lib/core.functions.php')
            ) {
                return false;
            }
        }

        return true;
    }

    #[\Override]
    public function getQueue(): array
    {
        $queue = [];

        // user
        if (\in_array('com.woltlab.wcf.user', $this->selectedData, true)) {
            if (\in_array('com.woltlab.wcf.user.group', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.group';
                if (\in_array('com.woltlab.wcf.user.rank', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wcf.user.rank';
                }
            }
            if (\in_array('com.woltlab.wcf.user.option', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.option';
            }
            $queue[] = 'com.woltlab.wcf.user';
            if (\in_array('com.woltlab.wcf.user.avatar', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.avatar';
            }
            if (\in_array('com.woltlab.wcf.user.coverPhoto', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.coverPhoto';
            }

            if (\in_array('com.woltlab.wcf.user.comment', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.comment';
                $queue[] = 'com.woltlab.wcf.user.comment.response';
            }

            if (\in_array('com.woltlab.wcf.user.follower', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.user.follower';
            }

            // conversation
            if ($this->getPackageVersion('com.woltlab.wcf.conversation') !== null) {
                if (\in_array('com.woltlab.wcf.conversation', $this->selectedData, true)) {
                    if (\in_array('com.woltlab.wcf.conversation.label', $this->selectedData, true)) {
                        $queue[] = 'com.woltlab.wcf.conversation.label';
                    }

                    $queue[] = 'com.woltlab.wcf.conversation';
                    $queue[] = 'com.woltlab.wcf.conversation.message';
                    $queue[] = 'com.woltlab.wcf.conversation.user';

                    if (\in_array('com.woltlab.wcf.conversation.attachment', $this->selectedData, true)) {
                        $queue[] = 'com.woltlab.wcf.conversation.attachment';
                    }
                }
            }
        }

        // board
        if ($this->getPackageVersion('com.woltlab.wbb') !== null) {
            if (\in_array('com.woltlab.wbb.board', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wbb.board';
                if (\in_array('com.woltlab.wcf.label', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wcf.label';
                }
                $queue[] = 'com.woltlab.wbb.thread';
                $queue[] = 'com.woltlab.wbb.post';

                if (\in_array('com.woltlab.wbb.acl', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wbb.acl';
                }
                if (\in_array('com.woltlab.wbb.attachment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wbb.attachment';
                }
                if (\in_array('com.woltlab.wbb.watchedThread', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wbb.watchedThread';
                }
                if (\in_array('com.woltlab.wbb.poll', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wbb.poll';
                    $queue[] = 'com.woltlab.wbb.poll.option';
                    $queue[] = 'com.woltlab.wbb.poll.option.vote';
                }
                if (\in_array('com.woltlab.wbb.like', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.wbb.like';
                }
            }
        }

        // smiley
        if (\in_array('com.woltlab.wcf.smiley', $this->selectedData, true)) {
            $queue[] = 'com.woltlab.wcf.smiley.category';
            $queue[] = 'com.woltlab.wcf.smiley';
        }

        // blog
        if ($this->getPackageVersion('com.woltlab.blog') !== null) {
            if (\in_array('com.woltlab.blog.entry', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.blog.blog';
                if (\in_array('com.woltlab.blog.category', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.blog.category';
                }
                $queue[] = 'com.woltlab.blog.entry';
                if (\in_array('com.woltlab.blog.entry.attachment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.blog.entry.attachment';
                }
                if (\in_array('com.woltlab.blog.entry.comment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.blog.entry.comment';
                    $queue[] = 'com.woltlab.blog.entry.comment.response';
                }
                if (\in_array('com.woltlab.blog.entry.like', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.blog.entry.like';
                }
            }
        }

        // gallery
        if ($this->getPackageVersion('com.woltlab.gallery') !== null) {
            if (\in_array('com.woltlab.gallery.image', $this->selectedData, true)) {
                if (\in_array('com.woltlab.gallery.category', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.gallery.category';
                }
                if (\in_array('com.woltlab.gallery.album', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.gallery.album';
                }
                $queue[] = 'com.woltlab.gallery.image';
                if (\in_array('com.woltlab.gallery.image.comment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.gallery.image.comment';
                    $queue[] = 'com.woltlab.gallery.image.comment.response';
                }
                if (\in_array('com.woltlab.gallery.image.like', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.gallery.image.like';
                }
                if (\in_array('com.woltlab.gallery.image.marker', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.gallery.image.marker';
                }
            }
        }

        // calendar
        if ($this->getPackageVersion('com.woltlab.calendar') !== null) {
            if (\in_array('com.woltlab.calendar.event', $this->selectedData, true)) {
                if (\in_array('com.woltlab.calendar.category', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.calendar.category';
                }
                $queue[] = 'com.woltlab.calendar.event';
                $queue[] = 'com.woltlab.calendar.event.date';
                if (\in_array('com.woltlab.calendar.event.attachment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.calendar.event.attachment';
                }
                if (\in_array('com.woltlab.calendar.event.date.comment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.calendar.event.date.comment';
                    $queue[] = 'com.woltlab.calendar.event.date.comment.response';
                }
                if (\in_array('com.woltlab.calendar.event.like', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.calendar.event.like';
                }
                if (\in_array('com.woltlab.calendar.event.date.participation', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.calendar.event.date.participation';
                }
            }
        }

        // filebase
        if ($this->getPackageVersion('com.woltlab.filebase') !== null) {
            if (\in_array('com.woltlab.filebase.file', $this->selectedData, true)) {
                if (\in_array('com.woltlab.filebase.category', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.filebase.category';
                }
                if (\in_array('com.woltlab.filebase.license', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.filebase.license';
                }
                $queue[] = 'com.woltlab.filebase.file';
                $queue[] = 'com.woltlab.filebase.file.version';

                if (\in_array('com.woltlab.filebase.file.attachment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.filebase.file.attachment';
                    $queue[] = 'com.woltlab.filebase.file.version.attachment';
                }

                if (\in_array('com.woltlab.filebase.file.comment', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.filebase.file.comment';
                    $queue[] = 'com.woltlab.filebase.file.comment.response';
                }
                if (\in_array('com.woltlab.filebase.file.like', $this->selectedData, true)) {
                    $queue[] = 'com.woltlab.filebase.file.like';
                    $queue[] = 'com.woltlab.filebase.file.version.like';
                }
            }
        }

        // cms pages, media, and articles
        if (\in_array('com.woltlab.wcf.page', $this->selectedData, true)) {
            $queue[] = 'com.woltlab.wcf.page';
        }
        if (\in_array('com.woltlab.wcf.media', $this->selectedData, true)) {
            if (\in_array('com.woltlab.wcf.media.category', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.media.category';
            }
            $queue[] = 'com.woltlab.wcf.media';
        }

        if (\in_array('com.woltlab.wcf.article', $this->selectedData, true)) {
            if (\in_array('com.woltlab.wcf.article.category', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.article.category';
            }

            $queue[] = 'com.woltlab.wcf.article';

            if (\in_array('com.woltlab.wcf.article.attachment', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.article.attachment';
            }
            if (\in_array('com.woltlab.wcf.article.comment', $this->selectedData, true)) {
                $queue[] = 'com.woltlab.wcf.article.comment';
                $queue[] = 'com.woltlab.wcf.article.comment.response';
            }
        }

        return $queue;
    }

    #[\Override]
    public function getDefaultDatabasePrefix(): string
    {
        return 'wcf1_';
    }

    public function countUserGroups(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user_group";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportUserGroups(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_user_group
                ORDER BY    groupID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();

        $groups = [];
        $i18nValues = [];
        while ($row = $statement->fetchArray()) {
            $groupDescription = $row['groupDescription'] ?? '';

            $groups[$row['groupID']] = [
                'groupName' => $row['groupName'],
                'groupDescription' => $groupDescription,
                'groupType' => $row['groupType'],
                'priority' => $row['priority'],
                'userOnlineMarking' => $row['userOnlineMarking'],
                'showOnTeamPage' => $row['showOnTeamPage'],
            ];

            if (\str_starts_with($row['groupName'], 'wcf.acp.group.group')) {
                $i18nValues[] = $row['groupName'];
            }
            if (\str_starts_with($groupDescription, 'wcf.acp.group.groupDescription')) {
                $i18nValues[] = $groupDescription;
            }
        }

        $i18nValues = $this->getI18nValues($i18nValues);

        foreach ($groups as $groupID => $groupData) {
            $i18nData = [];
            if (isset($i18nValues[$groupData['groupName']])) {
                $i18nData['groupName'] = $i18nValues[$groupData['groupName']];
            }
            if (isset($i18nValues[$groupData['groupDescription']])) {
                $i18nData['groupDescription'] = $i18nValues[$groupData['groupDescription']];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.group')
                ->import(
                    $groupID,
                    $groupData,
                    ['i18n' => $i18nData]
                );
        }
    }

    public function countUsers(): int
    {
        return (int)$this->__getMaxID("wcf" . $this->dbNo . "_user", 'userID');
    }

    public function exportUsers(int $offset, int $limit): void
    {
        // cache existing user options
        $existingUserOptions = [];
        $sql = "SELECT  optionName, optionID
                FROM    wcf1_user_option
                WHERE   optionName NOT LIKE 'option%'";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $existingUserOptions[$row['optionName']] = true;
        }

        // cache user options
        $userOptions = [];
        $sql = "SELECT  optionName, optionID
                FROM    wcf" . $this->dbNo . "_user_option";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $userOptions[$row['optionID']] = (isset($existingUserOptions[$row['optionName']]) ? $row['optionName'] : $row['optionID']);
        }

        // prepare password update
        $sql = "UPDATE  wcf1_user
                SET     password = ?
                WHERE   userID = ?";
        $passwordUpdateStatement = WCF::getDB()->prepare($sql);

        // get users
        $sql = "SELECT      user_option_value.*, user_table.*,
                            (
                                SELECT  GROUP_CONCAT(groupID)
                                FROM    wcf" . $this->dbNo . "_user_to_group
                                WHERE   userID = user_table.userID
                            ) AS groupIDs,
                            (
                                SELECT      GROUP_CONCAT(language.languageCode)
                                FROM        wcf" . $this->dbNo . "_user_to_language user_to_language
                                LEFT JOIN   wcf" . $this->dbNo . "_language language
                                ON          language.languageID = user_to_language.languageID
                                WHERE   user_to_language.userID = user_table.userID
                            ) AS languageCodes
                FROM        wcf" . $this->dbNo . "_user user_table
                LEFT JOIN   wcf" . $this->dbNo . "_user_option_value user_option_value
                ON          user_option_value.userID = user_table.userID
                WHERE       user_table.userID BETWEEN ? AND ?
                ORDER BY    user_table.userID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'username' => $row['username'],
                'password' => null,
                'email' => $row['email'],
                'registrationDate' => $row['registrationDate'],
                'banned' => $row['banned'],
                'banReason' => $row['banReason'],
                'activationCode' => $row['activationCode'],
                'oldUsername' => $row['oldUsername'],
                'registrationIpAddress' => $row['registrationIpAddress'],
                'disableAvatar' => $row['disableAvatar'],
                'disableAvatarReason' => $row['disableAvatarReason'],
                'signature' => $row['signature'],
                'signatureEnableHtml' => $row['signatureEnableHtml'],
                'disableSignature' => $row['disableSignature'],
                'disableSignatureReason' => $row['disableSignatureReason'],
                'userTitle' => $row['userTitle'],
                'lastActivityTime' => $row['lastActivityTime'],
                'authData' => $row['authData'],
            ];
            $additionalData = [
                'groupIDs' => $row['groupIDs'] !== null ? \explode(',', $row['groupIDs']) : [],
                'languages' => $row['languageCodes'] !== null ? \explode(',', $row['languageCodes']) : [],
                'options' => [],
            ];

            // handle user options
            foreach ($userOptions as $optionID => $optionName) {
                if (isset($row['userOption' . $optionID])) {
                    $additionalData['options'][$optionName] = $row['userOption' . $optionID];
                }
            }

            // import user
            $newUserID = ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user')
                ->import(
                    $row['userID'],
                    $data,
                    $additionalData
                );

            // update password hash
            if ($newUserID !== 0) {
                $passwordUpdateStatement->execute([$row['password'], $newUserID]);
            }
        }
    }

    public function countUserRanks(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user_rank";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportUserRanks(int $offset, int $limit): void
    {
        $titleSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_user_rank_l10n', 'rankTitle', 'rankID', 'user_rank');

        $sql = "SELECT      user_rank.*,
                            {$titleSelect} AS rankTitle,
                            (
                                SELECT  COUNT(*)
                                FROM    wcf" . $this->dbNo . "_user_rank_l10n
                                WHERE   rankID = user_rank.rankID
                                    AND isPristine = 0
                            ) AS modifiedTitles
                FROM        wcf" . $this->dbNo . "_user_rank user_rank
                ORDER BY    user_rank.rankID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        $ranks = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $imageFiles = $this->getFileLocations(
            \array_values(\array_filter(\array_column($ranks, 'rankImageFileID')))
        );

        foreach ($ranks as $row) {
            // The importer recognizes the unmodified default ranks by the name
            // of their phrase and restores the title in all languages.
            if (
                $row['modifiedTitles'] === 0
                && \preg_match('~^wcf\.user\.rank\.(administrator|moderator|user[0-5])$~', $row['l10nIdentifier'] ?? '') === 1
            ) {
                $row['rankTitle'] = $row['l10nIdentifier'];
            }

            $data = [
                'groupID' => $row['groupID'],
                'requiredPoints' => $row['requiredPoints'],
                'rankTitle' => $row['rankTitle'] ?? '',
                'cssClassName' => $row['cssClassName'],
                'repeatImage' => $row['repeatImage'],
                'requiredGender' => $row['requiredGender'],
                'hideTitle' => $row['hideTitle'],
            ];

            $additionalData = [];
            if (isset($imageFiles[$row['rankImageFileID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $imageFiles[$row['rankImageFileID']];
                $additionalData['imageLocation'] = $location;
                $additionalData['imageFilename'] = $filename;
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.rank')
                ->import(
                    $row['rankID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countFollowers(): int
    {
        return (int)$this->__getMaxID("wcf" . $this->dbNo . "_user_follow", 'followID');
    }

    public function exportFollowers(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_user_follow
                WHERE       followID BETWEEN ? AND ?
                ORDER BY    followID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'userID' => $row['userID'],
                'followUserID' => $row['followUserID'],
                'time' => $row['time'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.follower')
                ->import(0, $data);
        }
    }

    public function countProfileComments(): int
    {
        return $this->countComments('com.woltlab.wcf.user.profileComment');
    }

    public function exportProfileComments(int $offset, int $limit): void
    {
        $this->exportComments(
            'com.woltlab.wcf.user.profileComment',
            'com.woltlab.wcf.user.comment',
            $offset,
            $limit
        );
    }

    public function countProfileCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.wcf.user.profileComment');
    }

    public function exportProfileCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.wcf.user.profileComment',
            'com.woltlab.wcf.user.comment.response',
            $offset,
            $limit
        );
    }

    public function countUserAvatars(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user
                WHERE   avatarFileID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportUserAvatars(int $offset, int $limit): void
    {
        $sql = "SELECT   userID, avatarFileID
                FROM     wcf" . $this->dbNo . "_user
                WHERE    avatarFileID IS NOT NULL
                ORDER BY userID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();

        $userIDToFileID = $statement->fetchMap('userID', 'avatarFileID');
        $fileIDs = \array_values($userIDToFileID);
        $avatarLocations = $this->getFileLocations($fileIDs);

        foreach ($userIDToFileID as $userID => $fileID) {
            ['location' => $fileLocation, 'filename' => $avatarName] = $avatarLocations[$fileID];

            $data = [
                'avatarName' => $avatarName,
                'userID' => $userID,
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.avatar')
                ->import(
                    $fileID,
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    public function countUserCoverPhotos(): int
    {
        $sql = "SELECT   COUNT(*)
                FROM     wcf" . $this->dbNo . "_user
                WHERE    coverPhotoFileID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportUserCoverPhotos(int $offset, int $limit): void
    {
        $sql = "SELECT   userID, coverPhotoFileID
                FROM     wcf" . $this->dbNo . "_user
                WHERE    coverPhotoFileID IS NOT NULL
                ORDER BY userID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();

        $userIDToFileID = $statement->fetchMap('userID', 'coverPhotoFileID');
        $fileIDs = \array_values($userIDToFileID);
        $coverPhotoLocations = $this->getFileLocations($fileIDs);

        foreach ($userIDToFileID as $userID => $fileID) {
            ['location' => $fileLocation, 'filename' => $coverPhotoName] = $coverPhotoLocations[$fileID];

            $data = [
                'coverPhotoName' => $coverPhotoName,
                'userID' => $userID,
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.coverPhoto')
                ->import(
                    $fileID,
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    public function countUserOptions(): int
    {
        // get existing option names
        $optionsNames = $this->getExistingUserOptions();

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('categoryName IN (
            SELECT  categoryName
            FROM    wcf' . $this->dbNo . '_user_option_category
            WHERE   parentCategoryName = ?
        )', ['profile']);
        if ($optionsNames !== []) {
            $conditionBuilder->add('optionName NOT IN (?)', [$optionsNames]);
        }

        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user_option
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());

        return $statement->fetchSingleColumn() > 0 ? 1 : 0;
    }

    public function exportUserOptions(int $offset, int $limit): void
    {
        // get existing option names
        $optionsNames = $this->getExistingUserOptions();

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('categoryName IN (
            SELECT  categoryName
            FROM    wcf' . $this->dbNo . '_user_option_category
            WHERE   parentCategoryName = ?
        )', ['profile']);
        if ($optionsNames !== []) {
            $conditionBuilder->add('optionName NOT IN (?)', [$optionsNames]);
        }

        $l10nTable = 'wcf' . $this->dbNo . '_user_option_l10n';
        $nameSelect = $this->getL10nSelect($l10nTable, 'title', 'optionID', 'user_option');
        $descriptionSelect = $this->getL10nSelect($l10nTable, 'description', 'optionID', 'user_option');

        $sql = "SELECT  user_option.*,
                        {$nameSelect} AS name,
                        {$descriptionSelect} AS description
                FROM    wcf" . $this->dbNo . "_user_option user_option
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!self::isSupportedUserOptionType($row['optionType'])) {
                $row['optionType'] = 'textarea';
                $row['configuration'] = '';
            }

            $data = [
                'categoryName' => $row['categoryName'],
                'optionType' => $row['optionType'],
                'defaultValue' => $row['defaultValue'],
                'validationPattern' => $row['validationPattern'],
                'selectOptions' => $row['selectOptions'],
                'required' => $row['required'],
                'askDuringRegistration' => $row['askDuringRegistration'],
                'searchable' => $row['searchable'],
                'isDisabled' => $row['isDisabled'],
                'editable' => $row['editable'],
                'visible' => $row['visible'],
                'showOrder' => $row['showOrder'],
                'configuration' => $this->getUserOptionConfiguration($row['configuration'] ?? ''),
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.option')
                ->import(
                    $row['optionID'],
                    $data,
                    [
                        'name' => $row['name'] ?: $row['optionName'],
                        'description' => $row['description'] ?? '',
                    ]
                );
        }
    }

    /**
     * Returns true if the given option type is supported by user options,
     * either as a form option or as a legacy option type that is converted
     * into a form option.
     */
    private static function isSupportedUserOptionType(string $optionType): bool
    {
        return isset(UserOption::getAvailableFormOptions()[$optionType])
            || isset(UserOption::LEGACY_OPTION_TYPES[$optionType])
            // `birthday` is stored as-is and uses the date form option.
            || $optionType === 'birthday';
    }

    /**
     * Returns the configuration of a user option with monolingual labels for the
     * select options, since the language ids of the imported system differ.
     */
    private function getUserOptionConfiguration(string $configuration): string
    {
        if ($configuration === '') {
            return '';
        }

        $configuration = \json_decode($configuration, true, flags: \JSON_THROW_ON_ERROR);
        if (isset($configuration['selectOptions'])) {
            $defaultLanguageID = $this->getDefaultLanguageID();

            $selectOptions = [];
            foreach (\json_decode($configuration['selectOptions'], true, flags: \JSON_THROW_ON_ERROR) as $selectOption) {
                $values = $selectOption['value'];
                $value = $values[0] ?? $values[$defaultLanguageID] ?? \reset($values);
                $selectOption['value'] = [0 => $value !== false ? (string)$value : ''];
                $selectOptions[] = $selectOption;
            }

            $configuration['selectOptions'] = \json_encode($selectOptions, \JSON_THROW_ON_ERROR);
        }

        return \json_encode($configuration, \JSON_THROW_ON_ERROR);
    }

    public function countConversationLabels(): int
    {
        return (int)$this->__getMaxID("wcf" . $this->dbNo . "_conversation_label", 'labelID');
    }

    public function exportConversationLabels(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_conversation_label
                WHERE       labelID BETWEEN ? AND ?
                ORDER BY    labelID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'userID' => $row['userID'],
                'label' => $row['label'],
                'cssClassName' => $row['cssClassName'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.conversation.label')
                ->import($row['labelID'], $data);
        }
    }

    public function countConversations(): int
    {
        return (int)$this->__getMaxID("wcf" . $this->dbNo . "_conversation", 'conversationID');
    }

    public function exportConversations(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_conversation
                WHERE       conversationID BETWEEN ? AND ?
                ORDER BY    conversationID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'subject' => $row['subject'],
                'time' => $row['time'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'participantCanInvite' => $row['participantCanInvite'],
                'isClosed' => $row['isClosed'],
                'isDraft' => $row['isDraft'],
                'draftData' => $row['draftData'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.conversation')
                ->import($row['conversationID'], $data);
        }
    }

    public function countConversationMessages(): int
    {
        return (int)$this->__getMaxID("wcf" . $this->dbNo . "_conversation_message", 'messageID');
    }

    public function exportConversationMessages(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_conversation_message
                WHERE       messageID BETWEEN ? AND ?
                ORDER BY    messageID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'conversationID' => $row['conversationID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'message' => $row['message'],
                'time' => $row['time'],
                'attachments' => $row['attachments'],
                'enableHtml' => $row['enableHtml'],
                'ipAddress' => $row['ipAddress'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.conversation.message')
                ->import($row['messageID'], $data);
        }
    }

    public function countConversationUsers(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_conversation_to_user";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportConversationUsers(int $offset, int $limit): void
    {
        $conversationIDs = $userIDs = $rows = [];
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_conversation_to_user
                ORDER BY    conversationID, participantID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $rows[] = $row;
            $conversationIDs[] = $row['conversationID'];
            $userIDs[] = $row['participantID'];
        }

        // get labels
        $labels = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('label.labelID = label_to_object.labelID');
        $conditionBuilder->add('label_to_object.conversationID IN (?)', [$conversationIDs]);
        $conditionBuilder->add('label.userID IN (?)', [$userIDs]);

        $sql = "SELECT  label_to_object.conversationID, label.userID, label.labelID
                FROM    wcf" . $this->dbNo . "_conversation_label_to_object label_to_object,
                        wcf" . $this->dbNo . "_conversation_label label
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $labels[$row['conversationID']][$row['userID']][] = $row['labelID'];
        }

        foreach ($rows as $row) {
            $data = [
                'conversationID' => $row['conversationID'],
                'participantID' => $row['participantID'],
                'username' => $row['username'],
                'hideConversation' => $row['hideConversation'],
                'isInvisible' => $row['isInvisible'],
                'lastVisitTime' => $row['lastVisitTime'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.conversation.user')
                ->import(
                    0,
                    $data,
                    [
                        'labelIDs' => $labels[$row['conversationID']][$row['participantID']] ?? [],
                    ]
                );
        }
    }

    public function countConversationAttachments(): int
    {
        return $this->countAttachments('com.woltlab.wcf.conversation.message');
    }

    public function exportConversationAttachments(int $offset, int $limit): void
    {
        $this->exportAttachments(
            'com.woltlab.wcf.conversation.message',
            'com.woltlab.wcf.conversation.attachment',
            $offset,
            $limit
        );
    }

    public function countBoards(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wbb" . $this->dbNo . "_board";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn() > 0 ? 1 : 0;
    }

    public function exportBoards(int $offset, int $limit): void
    {
        $l10nTable = 'wbb' . $this->dbNo . '_board_l10n';
        $titleSelect = $this->getL10nSelect($l10nTable, 'title', 'boardID', 'board');
        $descriptionSelect = $this->getL10nSelect($l10nTable, 'description', 'boardID', 'board');
        $metaDescriptionSelect = $this->getL10nSelect($l10nTable, 'metaDescription', 'boardID', 'board');

        $sql = "SELECT      board.*,
                            {$titleSelect} AS title,
                            {$descriptionSelect} AS description,
                            {$metaDescriptionSelect} AS metaDescription
                FROM        wbb" . $this->dbNo . "_board board
                ORDER BY    board.parentID, board.position";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $this->boardCache[$row['parentID'] ?? 0][] = $row;
        }

        $this->exportBoardsRecursively(0, $this->getBoardL10nValues());
    }

    /**
     * Returns the values of multilingual boards by board id, column and the id
     * of the matching language in this system.
     *
     * @return array<int, array<string, array<int, string>>>
     */
    private function getBoardL10nValues(): array
    {
        $sql = "SELECT      l10n.boardID, l10n.title, l10n.description, l10n.metaDescription, language.languageCode
                FROM        wbb" . $this->dbNo . "_board_l10n l10n
                INNER JOIN  wcf" . $this->dbNo . "_language language
                ON          language.languageID = l10n.languageID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        $values = [];
        while ($row = $statement->fetchArray()) {
            $language = LanguageFactory::getInstance()->getLanguageByCode($row['languageCode']);
            if ($language === null) {
                continue;
            }

            foreach (['title', 'description', 'metaDescription'] as $columnName) {
                if ($row[$columnName] !== null) {
                    $values[$row['boardID']][$columnName][$language->languageID] = $row[$columnName];
                }
            }
        }

        return $values;
    }

    /**
     * @param array<int, array<string, array<int, string>>> $l10nValues
     */
    private function exportBoardsRecursively(int $parentID, array $l10nValues): void
    {
        foreach ($this->boardCache[$parentID] ?? [] as $board) {
            $data = [
                'parentID' => $board['parentID'],
                'position' => $board['position'],
                'boardType' => $board['boardType'],
                'title' => $board['title'] ?? '',
                'description' => $board['description'] ?? '',
                'descriptionUseHtml' => $board['descriptionUseHtml'],
                'externalURL' => $board['externalURL'],
                'time' => $board['time'],
                'metaDescription' => $board['metaDescription'] ?? '',
                'countUserPosts' => $board['countUserPosts'],
                'enableMarkingAsDone' => $board['enableMarkingAsDone'],
                'ignorable' => $board['ignorable'],
                'isClosed' => $board['isClosed'],
                'isCollapsedByDefault' => $board['isCollapsedByDefault'],
                'isDisabled' => $board['isDisabled'],
                'isInvisible' => $board['isInvisible'],
                'isPrivate' => $board['isPrivate'],
                'noIndex' => $board['noIndex'],
                'postsPerPage' => $board['postsPerPage'],
                'searchable' => $board['searchable'],
                'searchableForSimilarThreads' => $board['searchableForSimilarThreads'],
                'sortField' => $board['sortField'],
                'sortOrder' => $board['sortOrder'],
                'threadsPerPage' => $board['threadsPerPage'],
                'enableBestAnswer' => $board['enableBestAnswer'],
                'enableOfficialPosts' => $board['enableOfficialPosts'],
                'clicks' => $board['clicks'],
                'posts' => $board['posts'],
                'threads' => $board['threads'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.board')
                ->import(
                    $board['boardID'],
                    $data,
                    ['i18n' => $l10nValues[$board['boardID']] ?? []]
                );

            $this->exportBoardsRecursively($board['boardID'], $l10nValues);
        }
    }

    public function countThreads(): int
    {
        return (int)$this->__getMaxID("wbb" . $this->dbNo . "_thread", 'threadID');
    }

    public function exportThreads(int $offset, int $limit): void
    {
        // get thread ids
        $sql = "SELECT      threadID
                FROM        wbb" . $this->dbNo . "_thread
                WHERE       threadID BETWEEN ? AND ?
                ORDER BY    threadID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $threadIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);

        if ($threadIDs === []) {
            return;
        }

        // get tags
        $tags = $this->getTags('com.woltlab.wbb.thread', $threadIDs);

        // get labels
        $labels = $this->getLabels('com.woltlab.wbb.thread', $threadIDs);

        // get threads
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('threadID IN (?)', [$threadIDs]);

        $sql = "SELECT      thread.*, language.languageCode
                FROM        wbb" . $this->dbNo . "_thread thread
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = thread.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $data = [
                'boardID' => $row['boardID'],
                'topic' => $row['topic'],
                'time' => $row['time'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'views' => $row['views'],
                'isSticky' => $row['isSticky'],
                'isDisabled' => $row['isDisabled'],
                'isClosed' => $row['isClosed'],
                'isDeleted' => $row['isDeleted'],
                'movedThreadID' => $row['movedThreadID'],
                'movedTime' => $row['movedTime'],
                'isDone' => $row['isDone'],
                'deleteTime' => $row['deleteTime'],
                'lastPostTime' => $row['lastPostTime'],
                'hasLabels' => $row['hasLabels'],
            ];
            $additionalData = [];
            if ($row['languageCode'] !== null) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (isset($labels[$row['threadID']])) {
                $additionalData['labels'] = $labels[$row['threadID']];
            }
            if (isset($tags[$row['threadID']])) {
                $additionalData['tags'] = $tags[$row['threadID']];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.thread')
                ->import(
                    $row['threadID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countPosts(): int
    {
        return (int)$this->__getMaxID("wbb" . $this->dbNo . "_post", 'postID');
    }

    public function exportPosts(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wbb" . $this->dbNo . "_post
                WHERE       postID BETWEEN ? AND ?
                ORDER BY    postID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'threadID' => $row['threadID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'time' => $row['time'],
                'isDeleted' => $row['isDeleted'],
                'isDisabled' => $row['isDisabled'],
                'isClosed' => $row['isClosed'],
                'editorID' => $row['editorID'],
                'editor' => $row['editor'],
                'lastEditTime' => $row['lastEditTime'],
                'editCount' => $row['editCount'],
                'editReason' => $row['editReason'],
                'attachments' => $row['attachments'],
                'enableHtml' => $row['enableHtml'],
                'ipAddress' => $row['ipAddress'],
                'deleteTime' => $row['deleteTime'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.post')
                ->import($row['postID'], $data);
        }
    }

    public function countPostAttachments(): int
    {
        return $this->countAttachments('com.woltlab.wbb.post');
    }

    public function exportPostAttachments(int $offset, int $limit): void
    {
        $this->exportAttachments(
            'com.woltlab.wbb.post',
            'com.woltlab.wbb.attachment',
            $offset,
            $limit
        );
    }

    public function countWatchedThreads(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wbb" . $this->dbNo . "_thread_user_status";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportWatchedThreads(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wbb" . $this->dbNo . "_thread_user_status
                ORDER BY    userID, threadID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['threadID'],
                'userID' => $row['userID'],
                'status' => $row['status'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.watchedThread')
                ->import(0, $data);
        }
    }

    public function countPolls(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_poll
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);

        return $statement->fetchSingleColumn();
    }

    public function exportPolls(int $offset, int $limit): void
    {
        $questionSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_poll_l10n', 'question', 'pollID', 'poll');

        $sql = "SELECT      poll.*,
                            {$questionSelect} AS question
                FROM        wcf" . $this->dbNo . "_poll poll
                WHERE       poll.objectTypeID = ?
                ORDER BY    poll.pollID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([$this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post')]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['objectID'],
                'question' => $row['question'] ?? '',
                'time' => $row['time'],
                'endTime' => $row['endTime'],
                'isChangeable' => $row['isChangeable'],
                'isPublic' => $row['isPublic'],
                'sortByVotes' => $row['sortByVotes'],
                'resultsRequireVote' => $row['resultsRequireVote'],
                'maxVotes' => $row['maxVotes'],
                'votes' => $row['votes'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.poll')
                ->import($row['pollID'], $data);
        }
    }

    public function countPollOptions(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_poll_option
                WHERE   pollID IN (
                            SELECT  pollID
                            FROM    wcf" . $this->dbNo . "_poll
                            WHERE   objectTypeID = ?
                        )";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);

        return $statement->fetchSingleColumn();
    }

    public function exportPollOptions(int $offset, int $limit): void
    {
        $optionValueSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_poll_option_l10n', 'optionValue', 'optionID', 'poll_option');

        $sql = "SELECT      poll_option.*,
                            {$optionValueSelect} AS optionValue
                FROM        wcf" . $this->dbNo . "_poll_option poll_option
                WHERE       poll_option.pollID IN (
                                SELECT  pollID
                                FROM    wcf" . $this->dbNo . "_poll
                                WHERE   objectTypeID = ?
                            )
                ORDER BY    poll_option.optionID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'pollID' => $row['pollID'],
                'optionValue' => $row['optionValue'] ?? '',
                'showOrder' => $row['showOrder'],
                'votes' => $row['votes'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.poll.option')
                ->import($row['optionID'], $data);
        }
    }

    public function countPollOptionVotes(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_poll_option_vote
                WHERE   pollID IN (
                            SELECT  pollID
                            FROM    wcf" . $this->dbNo . "_poll
                            WHERE   objectTypeID = ?
                        )";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);

        return $statement->fetchSingleColumn();
    }

    public function exportPollOptionVotes(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_poll_option_vote
                WHERE       pollID IN (
                                SELECT  pollID
                                FROM    wcf" . $this->dbNo . "_poll
                                WHERE   objectTypeID = ?
                            )
                ORDER BY    optionID, userID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'pollID' => $row['pollID'],
                'optionID' => $row['optionID'],
                'userID' => $row['userID'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.poll.option.vote')
                ->import(0, $data);
        }
    }

    public function countPostLikes(): int
    {
        return $this->countLikes('com.woltlab.wbb.likeablePost');
    }

    public function exportPostLikes(int $offset, int $limit): void
    {
        $this->exportLikes(
            'com.woltlab.wbb.likeablePost',
            'com.woltlab.wbb.like',
            $offset,
            $limit
        );
    }

    public function countLabels(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_label";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn() > 0 ? 1 : 0;
    }

    public function exportLabels(int $offset, int $limit): void
    {
        // get labels
        $labels = [];
        $sql = "SELECT  *
                FROM    wcf" . $this->dbNo . "_label";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            if (!isset($labels[$row['groupID']])) {
                $labels[$row['groupID']] = [];
            }
            $labels[$row['groupID']][] = $row;
        }

        // get label groups
        $labelGroups = [];
        $groupNameSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_label_group_l10n', 'groupName', 'groupID', 'label_group');

        $sql = "SELECT  label_group.*,
                        {$groupNameSelect} AS groupName
                FROM    wcf" . $this->dbNo . "_label_group label_group";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $labelGroups[] = $row;
        }

        // get board ids
        $boardIDs = [];
        $sql = "SELECT  *
                FROM    wcf" . $this->dbNo . "_label_group_to_object
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.label.objectType', 'com.woltlab.wbb.board'),
        ]);
        while ($row = $statement->fetchArray()) {
            // `LabelGroupImporter` does not map the ids of the objects
            $boardID = ImportHandler::getInstance()->getNewID('com.woltlab.wbb.board', $row['objectID']);
            if ($boardID === null) {
                continue;
            }

            if (!isset($boardIDs[$row['groupID']])) {
                $boardIDs[$row['groupID']] = [];
            }
            $boardIDs[$row['groupID']][] = $boardID;
        }

        $objectType = ObjectTypeCache::getInstance()
            ->getObjectTypeByName('com.woltlab.wcf.label.objectType', 'com.woltlab.wbb.board');

        foreach ($labelGroups as $labelGroup) {
            // import label group
            $data = [
                'groupName' => $labelGroup['groupName'] ?? '',
                'groupDescription' => $labelGroup['groupDescription'],
            ];

            $additionalData = [
                'objects' => [
                    $objectType->objectTypeID => $boardIDs[$labelGroup['groupID']] ?? [],
                ],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.label.group')
                ->import(
                    $labelGroup['groupID'],
                    $data,
                    $additionalData
                );

            // import labels
            foreach ($labels[$labelGroup['groupID']] ?? [] as $label) {
                $data = [
                    'groupID' => $labelGroup['groupID'],
                    'label' => $label['label'],
                    'cssClassName' => $label['cssClassName'],
                ];

                ImportHandler::getInstance()
                    ->getImporter('com.woltlab.wcf.label')
                    ->import($label['labelID'], $data);
            }
        }
    }

    public function countACLs(): int
    {
        $sql = "SELECT (
                    SELECT  COUNT(*)
                    FROM    wcf" . $this->dbNo . "_acl_option_to_group
                ) + (
                    SELECT  COUNT(*)
                    FROM    wcf" . $this->dbNo . "_acl_option_to_user
                ) AS count";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportACLs(int $offset, int $limit): void
    {
        $objectTypeID = $this->getObjectTypeID('com.woltlab.wcf.acl', 'com.woltlab.wbb.board');

        $sql = "(
                    SELECT  acl_option.optionName, acl_option.optionID,
                            option_to_group.objectID, option_to_group.optionValue, 0 AS userID, option_to_group.groupID
                    FROM    wcf" . $this->dbNo . "_acl_option_to_group option_to_group,
                            wcf" . $this->dbNo . "_acl_option acl_option
                    WHERE   acl_option.optionID = option_to_group.optionID
                            AND acl_option.objectTypeID = ?
                )
                UNION
                (
                    SELECT  acl_option.optionName, acl_option.optionID,
                            option_to_user.objectID, option_to_user.optionValue, option_to_user.userID, 0 AS groupID
                    FROM    wcf" . $this->dbNo . "_acl_option_to_user option_to_user,
                            wcf" . $this->dbNo . "_acl_option acl_option
                    WHERE   acl_option.optionID = option_to_user.optionID
                            AND acl_option.objectTypeID = ?
                )
                ORDER BY    optionID, objectID, userID, groupID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([$objectTypeID, $objectTypeID]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['objectID'],
                'optionValue' => $row['optionValue'],
            ];
            if ($row['userID'] !== 0) {
                $data['userID'] = $row['userID'];
            }
            if ($row['groupID'] !== 0) {
                $data['groupID'] = $row['groupID'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.acl')
                ->import(
                    0,
                    $data,
                    ['optionName' => $row['optionName']]
                );
        }
    }

    public function countSmilies(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_smiley";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportSmilies(int $offset, int $limit): void
    {
        $titleSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_smiley_l10n', 'smileyTitle', 'smileyID', 'smiley');

        $sql = "SELECT      smiley.*,
                            {$titleSelect} AS smileyTitle
                FROM        wcf" . $this->dbNo . "_smiley smiley
                ORDER BY    smiley.smileyID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            $fileLocation = $this->fileSystemPath . $row['smileyPath'];

            $data = [
                'categoryID' => $row['categoryID'],
                'smileyTitle' => $row['smileyTitle'] ?? '',
                'smileyCode' => $row['smileyCode'],
                'aliases' => $row['aliases'],
                'showOrder' => $row['showOrder'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.smiley')
                ->import(
                    $row['smileyID'],
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    public function countSmileyCategories(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_category
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.category', 'com.woltlab.wcf.bbcode.smiley'),
        ]);

        return $statement->fetchSingleColumn();
    }

    public function exportSmileyCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.wcf.bbcode.smiley',
            'com.woltlab.wcf.smiley.category',
            $offset,
            $limit
        );
    }

    public function countBlogs(): int
    {
        return (int)$this->__getMaxID("blog" . $this->dbNo . "_blog", 'blogID');
    }

    public function exportBlogs(int $offset, int $limit): void
    {
        $sql = "SELECT      coverPhotoFileID
                FROM        blog" . $this->dbNo . "_blog
                WHERE       blogID BETWEEN ? AND ?
                        AND coverPhotoFileID IS NOT NULL
                ORDER BY    blogID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));

        $sql = "SELECT      blog.*, language.languageCode
                FROM        blog" . $this->dbNo . "_blog blog
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = blog.languageID
                WHERE       blog.blogID BETWEEN ? AND ?
                ORDER BY    blog.blogID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'userID' => $row['userID'],
                'username' => $row['username'],
                'title' => $row['title'],
                'description' => $row['description'],
                'accessLevel' => $row['accessLevel'],
                'isFeatured' => $row['isFeatured'],
            ];

            $additionalData = [];
            if ($row['languageCode'] !== null) {
                $additionalData['languageCode'] = $row['languageCode'];
            }

            if (isset($coverPhotoFiles[$row['coverPhotoFileID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                $additionalData['coverPhotoLocation'] = $location;
                $additionalData['coverPhotoFilename'] = $filename;
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.blog.blog')
                ->import(
                    $row['blogID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countBlogCategories(): int
    {
        return $this->countCategories('com.woltlab.blog.category');
    }

    public function exportBlogCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.blog.category',
            'com.woltlab.blog.category',
            $offset,
            $limit
        );
    }

    public function countBlogEntries(): int
    {
        return (int)$this->__getMaxID("blog" . $this->dbNo . "_entry", 'entryID');
    }

    public function exportBlogEntries(int $offset, int $limit): void
    {
        // get entry ids
        $sql = "SELECT      entryID
                FROM        blog" . $this->dbNo . "_entry
                WHERE       entryID BETWEEN ? AND ?
                ORDER BY    entryID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $entryIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);

        if ($entryIDs === []) {
            return;
        }

        // get tags
        $tags = $this->getTags('com.woltlab.blog.entry', $entryIDs);

        // get categories
        $categories = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('entryID IN (?)', [$entryIDs]);

        $sql = "SELECT  *
                FROM    blog" . $this->dbNo . "_entry_to_category
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($categories[$row['entryID']])) {
                $categories[$row['entryID']] = [];
            }
            $categories[$row['entryID']][] = $row['categoryID'];
        }

        // get entries
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('entry.entryID IN (?)', [$entryIDs]);

        $sql = "SELECT  entry.coverPhotoFileID
                FROM    blog" . $this->dbNo . "_entry entry
                " . $conditionBuilder . "
                    AND entry.coverPhotoFileID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));

        $sql = "SELECT      entry.*, language.languageCode
                FROM        blog" . $this->dbNo . "_entry entry
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = entry.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            if ($row['languageCode'] !== null) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (isset($tags[$row['entryID']])) {
                $additionalData['tags'] = $tags[$row['entryID']];
            }
            if (isset($categories[$row['entryID']])) {
                $additionalData['categories'] = $categories[$row['entryID']];
            }
            if (isset($coverPhotoFiles[$row['coverPhotoFileID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                $additionalData['coverPhotoLocation'] = $location;
                $additionalData['coverPhotoFilename'] = $filename;
            }

            $data = [
                'blogID' => $row['blogID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'time' => $row['time'],
                'attachments' => $row['attachments'],
                'comments' => $row['comments'],
                'views' => $row['views'],
                'enableHtml' => $row['enableHtml'],
                'enableComments' => $row['enableComments'],
                'isDisabled' => $row['isDisabled'],
                'isDeleted' => $row['isDeleted'],
                'isPublished' => $row['isPublished'],
                'isDraft' => $row['isDraft'],
                'publicationDate' => $row['publicationDate'],
                'ipAddress' => $row['ipAddress'],
                'deleteTime' => $row['deleteTime'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.blog.entry')
                ->import(
                    $row['entryID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countBlogAttachments(): int
    {
        return $this->countAttachments('com.woltlab.blog.entry');
    }

    public function exportBlogAttachments(int $offset, int $limit): void
    {
        $this->exportAttachments(
            'com.woltlab.blog.entry',
            'com.woltlab.blog.entry.attachment',
            $offset,
            $limit
        );
    }

    public function countBlogComments(): int
    {
        return $this->countComments('com.woltlab.blog.entryComment');
    }

    public function exportBlogComments(int $offset, int $limit): void
    {
        $this->exportComments(
            'com.woltlab.blog.entryComment',
            'com.woltlab.blog.entry.comment',
            $offset,
            $limit
        );
    }

    public function countBlogCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.blog.entryComment');
    }

    public function exportBlogCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.blog.entryComment',
            'com.woltlab.blog.entry.comment.response',
            $offset,
            $limit
        );
    }

    public function countBlogEntryLikes(): int
    {
        return $this->countLikes('com.woltlab.blog.likeableEntry');
    }

    public function exportBlogEntryLikes(int $offset, int $limit): void
    {
        $this->exportLikes('com.woltlab.blog.likeableEntry', 'com.woltlab.blog.entry.like', $offset, $limit);
    }

    public function countGalleryAlbums(): int
    {
        return (int)$this->__getMaxID("gallery" . $this->dbNo . "_album", 'albumID');
    }

    public function exportGalleryAlbums(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        gallery" . $this->dbNo . "_album
                WHERE       albumID BETWEEN ? AND ?
                ORDER BY    albumID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'userID' => $row['userID'],
                'username' => $row['username'],
                'title' => $row['title'],
                'description' => $row['description'],
                'lastUpdateTime' => $row['lastUpdateTime'],
                'accessLevel' => $row['accessLevel'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.gallery.album')
                ->import($row['albumID'], $data);
        }
    }

    public function countGalleryCategories(): int
    {
        return $this->countCategories('com.woltlab.gallery.category');
    }

    public function exportGalleryCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.gallery.category',
            'com.woltlab.gallery.category',
            $offset,
            $limit
        );
    }

    public function countGalleryImages(): int
    {
        return (int)$this->__getMaxID("gallery" . $this->dbNo . "_image", 'imageID');
    }

    public function exportGalleryImages(int $offset, int $limit): void
    {
        // fetch image data
        $sql = "SELECT      *
                FROM        gallery" . $this->dbNo . "_image
                WHERE       imageID BETWEEN ? AND ?
                ORDER BY    imageID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);

        $imageIDs = $images = $fileIDs = [];
        while ($row = $statement->fetchArray()) {
            $imageIDs[] = $row['imageID'];

            if ($row['fileID'] !== null) {
                $fileIDs[$row['imageID']] = $row['fileID'];
            }

            $images[$row['imageID']] = [
                'tmpHash' => $row['tmpHash'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'albumID' => $row['albumID'],
                'title' => $row['title'],
                'description' => $row['description'],
                'filename' => $row['filename'],
                'fileExtension' => $row['fileExtension'],
                'fileHash' => $row['fileHash'],
                'comments' => $row['comments'],
                'views' => $row['views'],
                'cumulativeLikes' => $row['cumulativeLikes'],
                'uploadTime' => $row['uploadTime'],
                'creationTime' => $row['creationTime'],
                'orientation' => $row['orientation'],
                'camera' => $row['camera'],
                'location' => $row['location'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'thumbnailX' => $row['thumbnailX'],
                'thumbnailY' => $row['thumbnailY'],
                'thumbnailHeight' => $row['thumbnailHeight'],
                'thumbnailWidth' => $row['thumbnailWidth'],
                'tinyThumbnailSize' => $row['tinyThumbnailSize'],
                'smallThumbnailSize' => $row['smallThumbnailSize'],
                'mediumThumbnailSize' => $row['mediumThumbnailSize'],
                'largeThumbnailSize' => $row['largeThumbnailSize'],
                'ipAddress' => $row['ipAddress'],
                'enableComments' => $row['enableComments'],
                'isDisabled' => $row['isDisabled'],
                'isDeleted' => $row['isDeleted'],
                'deleteTime' => $row['deleteTime'],
                'exifData' => $row['exifData'],
                'enableHtml' => $row['enableHtml'],
                'rawExifData' => $row['rawExifData'],
                'hasEmbeddedObjects' => $row['hasEmbeddedObjects'],
                'hasMarkers' => $row['hasMarkers'],
                'showOrder' => $row['showOrder'],
                'hasOriginalWatermark' => $row['hasOriginalWatermark'],
            ];
        }

        if ($imageIDs === []) {
            return;
        }

        // fetch tags
        $tags = $this->getTags('com.woltlab.gallery.image', $imageIDs);

        // fetch categories
        $categories = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('imageID IN (?)', [$imageIDs]);

        $sql = "SELECT  *
                FROM    gallery" . $this->dbNo . "_image_to_category
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($categories[$row['imageID']])) {
                $categories[$row['imageID']] = [];
            }
            $categories[$row['imageID']][] = $row['categoryID'];
        }

        $files = $this->getFileLocations(\array_values($fileIDs));
        $imageFilePath = $this->getPackageDir('com.woltlab.gallery') . 'userImages/';

        foreach ($images as $imageID => $imageData) {
            $file = $files[$fileIDs[$imageID] ?? 0] ?? null;
            if ($file !== null) {
                $fileLocation = $file['location'];
                $imageData['filename'] = $file['filename'];
                $imageData['fileExtension'] = \pathinfo($file['filename'], \PATHINFO_EXTENSION);
            } else {
                // The image has not been migrated to the upload API yet.
                $fileLocation = $imageFilePath . \substr($imageData['fileHash'], 0, 2) . '/' . $imageID . '-' . $imageData['fileHash'] . '.' . $imageData['fileExtension'];
            }

            $additionalData = [
                'fileLocation' => $fileLocation,
            ];

            if (isset($categories[$imageID])) {
                $additionalData['categories'] = $categories[$imageID];
            }
            if (isset($tags[$imageID])) {
                $additionalData['tags'] = $tags[$imageID];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.gallery.image')
                ->import(
                    $imageID,
                    $imageData,
                    $additionalData
                );
        }
    }

    public function countGalleryImageMarkers(): int
    {
        return (int)$this->__getMaxID("gallery" . $this->dbNo . "_image_marker", 'markerID');
    }

    public function exportGalleryImageMarkers(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        gallery" . $this->dbNo . "_image_marker
                WHERE       markerID BETWEEN ? AND ?
                ORDER BY    markerID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'imageID' => $row['imageID'],
                'positionX' => $row['positionX'],
                'positionY' => $row['positionY'],
                'userID' => $row['userID'],
                'description' => $row['description'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.gallery.image.marker')
                ->import($row['markerID'], $data);
        }
    }

    public function countGalleryComments(): int
    {
        return $this->countComments('com.woltlab.gallery.imageComment');
    }

    public function exportGalleryComments(int $offset, int $limit): void
    {
        $this->exportComments(
            'com.woltlab.gallery.imageComment',
            'com.woltlab.gallery.image.comment',
            $offset,
            $limit
        );
    }

    public function countGalleryCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.gallery.imageComment');
    }

    public function exportGalleryCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.gallery.imageComment',
            'com.woltlab.gallery.image.comment.response',
            $offset,
            $limit
        );
    }

    public function countGalleryImageLikes(): int
    {
        return $this->countLikes('com.woltlab.gallery.likeableImage');
    }

    public function exportGalleryImageLikes(int $offset, int $limit): void
    {
        $this->exportLikes('com.woltlab.gallery.likeableImage', 'com.woltlab.gallery.image.like', $offset, $limit);
    }

    public function countCalendarEvents(): int
    {
        return (int)$this->__getMaxID("calendar" . $this->dbNo . "_event", 'eventID');
    }

    public function exportCalendarEvents(int $offset, int $limit): void
    {
        // get event ids
        $sql = "SELECT      eventID
                FROM        calendar" . $this->dbNo . "_event
                WHERE       eventID BETWEEN ? AND ?
                ORDER BY    eventID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $eventIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);

        if ($eventIDs === []) {
            return;
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('eventID IN (?)', [$eventIDs]);
        $conditionBuilder->add('coverPhotoFileID IS NOT NULL');

        $sql = "SELECT coverPhotoFileID
                FROM   calendar" . $this->dbNo . "_event
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));

        // get tags
        $tags = $this->getTags('com.woltlab.calendar.event', $eventIDs);

        // get event
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('event.eventID IN (?)', [$eventIDs]);
        $sql = "SELECT      event.*, language.languageCode
                FROM        calendar" . $this->dbNo . "_event event
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = event.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            if ($row['languageCode'] !== null) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (isset($tags[$row['eventID']])) {
                $additionalData['tags'] = $tags[$row['eventID']];
            }

            $data = [
                'categoryID' => $row['categoryID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'time' => $row['time'],
                'views' => $row['views'],
                'enableHtml' => $row['enableHtml'],
                'enableComments' => $row['enableComments'],
                'isDisabled' => $row['isDisabled'],
                'isDeleted' => $row['isDeleted'],
                'ipAddress' => $row['ipAddress'],
                'deleteTime' => $row['deleteTime'],
                'location' => $row['location'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'enableParticipation' => $row['enableParticipation'],
                'participationEndTime' => $row['participationEndTime'],
                'maxParticipants' => $row['maxParticipants'],
                'maxCompanions' => $row['maxCompanions'],
                'participationIsChangeable' => $row['participationIsChangeable'],
                'participationIsPublic' => $row['participationIsPublic'],
                'inviteOnly' => $row['inviteOnly'],
                ...$this->getEventDateData($row),
            ];

            if (isset($coverPhotoFiles[$row['coverPhotoFileID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                $additionalData['coverPhotoLocation'] = $location;
                $additionalData['coverPhotoFilename'] = $filename;
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.calendar.event')
                ->import(
                    $row['eventID'],
                    $data,
                    $additionalData
                );
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function getEventDateData(array $row): array
    {
        return [
            'isFullDay' => $row['isFullDay'],
            'firstDayOfWeek' => $row['firstDayOfWeek'],
            'startTime' => $row['startTime'],
            'endTime' => $row['endTime'],
            'timezone' => $row['timezone'] !== '' ? $row['timezone'] : 'UTC',
            'repeatType' => $row['repeatType'] !== '' ? $row['repeatType'] : null,
            'repeatWeeklyByDay' => $row['repeatWeeklyByDay'] ?? '',
            'repeatMonthlyByMonthDay' => $row['repeatMonthlyByMonthDay'],
            'repeatMonthlyDayOffset' => $row['repeatMonthlyDayOffset'],
            'repeatMonthlyByWeekDay' => $row['repeatMonthlyByWeekDay'],
            'repeatYearlyByMonthDay' => $row['repeatYearlyByMonthDay'],
            'repeatYearlyDayOffset' => $row['repeatYearlyDayOffset'],
            'repeatYearlyByWeekDay' => $row['repeatYearlyByWeekDay'],
            'repeatYearlyByMonth' => $row['repeatYearlyByMonth'],
            'repeatEndType' => $row['repeatEndType'],
            'repeatInterval' => $row['repeatInterval'],
            'repeatEndCount' => $row['repeatEndCount'],
            'repeatEndDate' => $row['repeatEndDate'],
        ];
    }

    public function countCalendarEventDates(): int
    {
        return (int)$this->__getMaxID("calendar" . $this->dbNo . "_event_date", 'eventDateID');
    }

    public function exportCalendarEventDates(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        calendar" . $this->dbNo . "_event_date
                WHERE       eventDateID BETWEEN ? AND ?
                ORDER BY    eventDateID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'eventID' => $row['eventID'],
                'startTime' => $row['startTime'],
                'endTime' => $row['endTime'],
                'isFullDay' => $row['isFullDay'],
                'participants' => $row['participants'],
                'cancelTime' => $row['cancelTime'],
                // `EventDateImporter` does not map this user id
                'canceledByUserID' => ImportHandler::getInstance()
                    ->getNewID('com.woltlab.wcf.user', $row['canceledByUserID']),
                'canceledByUsername' => $row['canceledByUsername'],
                'cancelReason' => $row['cancelReason'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.calendar.event.date')
                ->import($row['eventDateID'], $data);
        }
    }

    public function countCalendarEventDateParticipation(): int
    {
        return (int)$this->__getMaxID("calendar" . $this->dbNo . "_event_date_participation", 'participationID');
    }

    public function exportCalendarEventDateParticipation(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        calendar" . $this->dbNo . "_event_date_participation
                WHERE       participationID BETWEEN ? AND ?
                ORDER BY    participationID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'eventDateID' => $row['eventDateID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'decision' => $row['decision'],
                'decisionTime' => $row['decisionTime'],
                'participants' => $row['participants'],
                'message' => $row['message'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.calendar.event.date.participation')
                ->import($row['participationID'], $data);
        }
    }

    public function countCalendarCategories(): int
    {
        return $this->countCategories('com.woltlab.calendar.category');
    }

    public function exportCalendarCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.calendar.category',
            'com.woltlab.calendar.category',
            $offset,
            $limit
        );
    }

    public function countCalendarAttachments(): int
    {
        return $this->countAttachments('com.woltlab.calendar.event');
    }

    public function exportCalendarAttachments(int $offset, int $limit): void
    {
        $this->exportAttachments(
            'com.woltlab.calendar.event',
            'com.woltlab.calendar.event.attachment',
            $offset,
            $limit
        );
    }

    public function countCalendarEventDateComments(): int
    {
        return $this->countComments('com.woltlab.calendar.eventDateComment');
    }

    public function exportCalendarEventDateComments(int $offset, int $limit): void
    {
        $this->exportComments(
            'com.woltlab.calendar.eventDateComment',
            'com.woltlab.calendar.event.date.comment',
            $offset,
            $limit
        );
    }

    public function countCalendarEventDateCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.calendar.eventDateComment');
    }

    public function exportCalendarEventDateCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.calendar.eventDateComment',
            'com.woltlab.calendar.event.date.comment.response',
            $offset,
            $limit
        );
    }

    public function countCalendarEventLikes(): int
    {
        return $this->countLikes('com.woltlab.calendar.likeableEvent');
    }

    public function exportCalendarEventLikes(int $offset, int $limit): void
    {
        $this->exportLikes(
            'com.woltlab.calendar.likeableEvent',
            'com.woltlab.calendar.event.like',
            $offset,
            $limit
        );
    }

    public function countFilebaseCategories(): int
    {
        return $this->countCategories('com.woltlab.filebase.category');
    }

    public function exportFilebaseCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.filebase.category',
            'com.woltlab.filebase.category',
            $offset,
            $limit
        );
    }

    public function countFilebaseLicenses(): int
    {
        return (int)$this->__getMaxID("filebase" . $this->dbNo . "_license", 'licenseID');
    }

    public function exportFilebaseLicenses(int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        filebase" . $this->dbNo . "_license
                WHERE       licenseID BETWEEN ? AND ?
                ORDER BY    licenseID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);

        $sql = "SELECT      l10n.languageID, l10n.text, language.languageCode
                FROM        filebase" . $this->dbNo . "_license_l10n l10n
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = l10n.languageID
                WHERE       l10n.licenseID = ?";
        $l10nStatement = $this->database->prepareUnmanaged($sql);

        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            $data = [
                'licenseName' => $row['licenseName'],
                'licenseURL' => $row['licenseURL'],
                'licenseType' => $row['licenseType'],
            ];
            if ($row['licenseType'] === License::LICENSE_TYPE_TEXT) {
                $l10nStatement->execute([$row['licenseID']]);
                while ($l10nRow = $l10nStatement->fetchArray()) {
                    // A `languageID` of `NULL` denotes a monolingual value.
                    if ($l10nRow['languageID'] === null) {
                        $data['licenseText'] = $l10nRow['text'];
                    } elseif ($l10nRow['languageCode'] !== null) {
                        $additionalData['licenseText'][$l10nRow['languageCode']] = $l10nRow['text'];
                    }
                }
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.filebase.license')
                ->import(
                    $row['licenseID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countFilebaseFiles(): int
    {
        return (int)$this->__getMaxID("filebase" . $this->dbNo . "_file", 'fileID');
    }

    public function exportFilebaseFiles(int $offset, int $limit): void
    {
        // get file ids
        $sql = "SELECT      fileID
                FROM        filebase" . $this->dbNo . "_file
                WHERE       fileID BETWEEN ? AND ?
                ORDER BY    fileID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $fileIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if ($fileIDs === []) {
            return;
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('fileID IN (?)', [$fileIDs]);

        $sql = "SELECT fileIconID
                FROM   filebase" . $this->dbNo . "_file
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $coreFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));

        // get file contents
        $fileContents = $fileContentIDs = [];
        $sql = "SELECT      file_content.*, language.languageCode
                FROM        filebase" . $this->dbNo . "_file_content file_content
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = file_content.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $fileContents[$row['fileID']][$row['languageCode'] ?? ''] = $row;
            $fileContentIDs[] = $row['fileContentID'];
        }

        // get tags
        $tags = $this->getTags('com.woltlab.filebase.file', $fileContentIDs);

        // get files
        $sql = "SELECT  *
                FROM    filebase" . $this->dbNo . "_file
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $contents = [];
            if (isset($fileContents[$row['fileID']])) {
                foreach ($fileContents[$row['fileID']] as $languageCode => $fileContent) {
                    $contents[$languageCode] = [
                        'subject' => $fileContent['subject'],
                        'teaser' => $fileContent['teaser'],
                        'message' => $fileContent['message'],
                        'tags' => $tags[$fileContent['fileContentID']] ?? [],
                    ];
                }
            }

            $additionalData = [
                'contents' => $contents,
            ];

            $data = [
                'categoryID' => $row['categoryID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'time' => $row['time'],
                'website' => $row['website'],
                'enableHtml' => $row['enableHtml'],
                'enableComments' => $row['enableComments'],
                'isDisabled' => $row['isDisabled'],
                'isDeleted' => $row['isDeleted'],
                'ipAddress' => $row['ipAddress'],
                'deleteTime' => $row['deleteTime'],
                'licenseID' => $row['licenseID'],
                'licenseName' => $row['licenseName'],
                'licenseType' => $row['licenseType'],
                'licenseURL' => $row['licenseURL'] ?? '',
                'licenseText' => $row['licenseText'] ?? '',
                'downloads' => $row['downloads'],
                'isFeatured' => $row['isFeatured'],
                'lastChangeTime' => $row['lastChangeTime'],
            ];

            // file icon
            if (isset($coreFiles[$row['fileIconID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $coreFiles[$row['fileIconID']];
                $additionalData['iconLocation'] = $location;
                $additionalData['iconFilename'] = $filename;
            } elseif ($row['iconHash'] !== '') {
                // The icon has not been migrated to the upload API yet.
                $data['iconHash'] = $row['iconHash'];
                $data['iconExtension'] = $row['iconExtension'];
                $additionalData['iconLocation'] = $this->getPackageDir('com.woltlab.filebase') . 'images/file/' . \substr($row['iconHash'], 0, 2) . '/' . $row['fileID'] . '.' . $row['iconExtension'];
            }
            if ($row['fontAwesomeIcon'] !== '') {
                $data['fontAwesomeIcon'] = $row['fontAwesomeIcon'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.filebase.file')
                ->import(
                    $row['fileID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countFilebaseFileVersions(): int
    {
        return (int)$this->__getMaxID("filebase" . $this->dbNo . "_file_version", 'versionID');
    }

    public function exportFilebaseFileVersions(int $offset, int $limit): void
    {
        // get version ids
        $sql = "SELECT      versionID
                FROM        filebase" . $this->dbNo . "_file_version
                WHERE       versionID BETWEEN ? AND ?
                ORDER BY    versionID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        $versionIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if ($versionIDs === []) {
            return;
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('versionID IN (?)', [$versionIDs]);

        $sql = "SELECT coreFileID
                FROM   filebase" . $this->dbNo . "_file_version
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $coreFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));

        // get version contents
        $versionContents = [];
        $sql = "SELECT      version_content.*, language.languageCode
                FROM        filebase" . $this->dbNo . "_file_version_content version_content
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = version_content.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $versionContents[$row['versionID']][$row['languageCode'] ?? ''] = $row;
        }

        // get versions
        $sql = "SELECT  *
                FROM    filebase" . $this->dbNo . "_file_version
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $contents = [];
            if (isset($versionContents[$row['versionID']])) {
                foreach ($versionContents[$row['versionID']] as $languageCode => $versionContent) {
                    $contents[$languageCode] = [
                        'description' => $versionContent['description'],
                    ];
                }
            }

            $data = [
                'fileID' => $row['fileID'],
                'versionNumber' => $row['versionNumber'],
                'filename' => $row['filename'],
                'filesize' => $row['filesize'],
                'fileType' => $row['fileType'],
                'fileHash' => $row['fileHash'],
                'uploadTime' => $row['uploadTime'],
                'downloads' => $row['downloads'],
                'downloadURL' => $row['downloadURL'],
                'isDisabled' => $row['isDisabled'],
                'isDeleted' => $row['isDeleted'],
                'deleteTime' => $row['deleteTime'],
                'ipAddress' => $row['ipAddress'],
                'enableHtml' => $row['enableHtml'],
            ];

            $additionalData = [
                'contents' => $contents,
                'fileLocation' => '',
            ];
            if (isset($coreFiles[$row['coreFileID'] ?? 0])) {
                ['location' => $location, 'filename' => $filename] = $coreFiles[$row['coreFileID']];
                $additionalData['fileLocation'] = $location;
                $data['filename'] = $filename;
            } elseif ($row['downloadURL'] === '') {
                // The file has not been migrated to the upload API yet.
                $additionalData['fileLocation'] = $this->getPackageDir('com.woltlab.filebase') . 'files/' . \substr($row['fileHash'], 0, 2) . '/' . $row['versionID'] . '-' . $row['fileHash'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.filebase.file.version')
                ->import(
                    $row['versionID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countFilebaseFileComments(): int
    {
        return $this->countComments('com.woltlab.filebase.fileComment');
    }

    public function exportFilebaseFileComments(int $offset, int $limit): void
    {
        $this->exportComments(
            'com.woltlab.filebase.fileComment',
            'com.woltlab.filebase.file.comment',
            $offset,
            $limit
        );
    }

    public function countFilebaseFileCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.filebase.fileComment');
    }

    public function exportFilebaseFileCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.filebase.fileComment',
            'com.woltlab.filebase.file.comment.response',
            $offset,
            $limit
        );
    }

    public function countFilebaseFileLikes(): int
    {
        return $this->countLikes('com.woltlab.filebase.likeableFile');
    }

    public function exportFilebaseFileLikes(int $offset, int $limit): void
    {
        $this->exportLikes(
            'com.woltlab.filebase.likeableFile',
            'com.woltlab.filebase.file.like',
            $offset,
            $limit
        );
    }

    public function countFilebaseFileVersionLikes(): int
    {
        return $this->countLikes('com.woltlab.filebase.likeableFileVersion');
    }

    public function exportFilebaseFileVersionLikes(int $offset, int $limit): void
    {
        $this->exportLikes(
            'com.woltlab.filebase.likeableFileVersion',
            'com.woltlab.filebase.file.version.like',
            $offset,
            $limit
        );
    }

    public function countFilebaseFileAttachments(): int
    {
        return $this->countContentAttachments(
            'com.woltlab.filebase.file.content',
            'com.woltlab.filebase.file'
        );
    }

    public function exportFilebaseFileAttachments(int $offset, int $limit): void
    {
        $this->exportContentAttachments(
            'com.woltlab.filebase.file.content',
            'com.woltlab.filebase.file',
            'com.woltlab.filebase.file.attachment',
            $offset,
            $limit
        );
    }

    public function countFilebaseFileVersionAttachments(): int
    {
        return $this->countContentAttachments(
            'com.woltlab.filebase.version.content',
            'com.woltlab.filebase.version'
        );
    }

    public function exportFilebaseFileVersionAttachments(int $offset, int $limit): void
    {
        $this->exportContentAttachments(
            'com.woltlab.filebase.version.content',
            'com.woltlab.filebase.version',
            'com.woltlab.filebase.file.version.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts the attachments that belong to the content of an article, a file or
     * a version and those that still belong to the object itself, because the
     * attachment migration of 6.3 has not run in the imported system yet.
     */
    private function countContentAttachments(string $contentObjectType, string $legacyObjectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_attachment
                WHERE   objectTypeID IN (?, ?)
                    AND objectID IS NOT NULL
                    AND fileID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $contentObjectType),
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $legacyObjectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    /**
     * Exports the attachments counted by `countContentAttachments()`. An
     * attachment of a content is exported with the id of its article, file or
     * version and the language code of the content.
     *
     * @param 'com.woltlab.wcf.article.content'|'com.woltlab.filebase.file.content'|'com.woltlab.filebase.version.content' $contentObjectType
     */
    private function exportContentAttachments(
        string $contentObjectType,
        string $legacyObjectType,
        string $importer,
        int $offset,
        int $limit
    ): void {
        $contentObjectTypeID = $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $contentObjectType);

        $sql = "SELECT      attachmentID, objectTypeID, objectID, userID, downloads, lastDownloadTime, uploadTime, showOrder, fileID
                FROM        wcf" . $this->dbNo . "_attachment
                WHERE       objectTypeID IN (?, ?)
                        AND objectID IS NOT NULL
                        AND fileID IS NOT NULL
                ORDER BY    attachmentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $contentObjectTypeID,
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $legacyObjectType),
        ]);
        $attachments = $statement->fetchAll(\PDO::FETCH_ASSOC);
        if ($attachments === []) {
            return;
        }

        $contentIDs = [];
        foreach ($attachments as $attachment) {
            if ($attachment['objectTypeID'] === $contentObjectTypeID) {
                $contentIDs[] = $attachment['objectID'];
            }
        }
        $contents = $this->getAttachmentContents($contentObjectType, $contentIDs);
        $files = $this->getFileLocations(\array_column($attachments, 'fileID'));

        foreach ($attachments as $attachment) {
            if (!isset($files[$attachment['fileID']])) {
                continue;
            }

            $objectID = $attachment['objectID'];
            $additionalData = [
                'fileLocation' => $files[$attachment['fileID']]['location'],
            ];
            if ($attachment['objectTypeID'] === $contentObjectTypeID) {
                $content = $contents[$attachment['objectID']] ?? null;
                if ($content === null) {
                    continue;
                }

                $objectID = $content['objectID'];
                $additionalData['languageCode'] = $content['languageCode'];
            }

            $data = [
                'objectID' => $objectID,
                'userID' => $attachment['userID'],
                'filename' => $files[$attachment['fileID']]['filename'],
                'downloads' => $attachment['downloads'],
                'lastDownloadTime' => $attachment['lastDownloadTime'],
                'uploadTime' => $attachment['uploadTime'],
                'showOrder' => $attachment['showOrder'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(
                    $attachment['attachmentID'],
                    $data,
                    $additionalData
                );
        }
    }

    /**
     * Returns the id of the article, file or version and the language code of
     * each content, an empty string denotes a content without a language.
     *
     * @param 'com.woltlab.wcf.article.content'|'com.woltlab.filebase.file.content'|'com.woltlab.filebase.version.content' $contentObjectType
     * @param list<int> $contentIDs
     * @return array<int, array{objectID: int, languageCode: string}>
     */
    private function getAttachmentContents(string $contentObjectType, array $contentIDs): array
    {
        if ($contentIDs === []) {
            return [];
        }

        [$tableName, $contentIndexName, $objectIndexName] = match ($contentObjectType) {
            'com.woltlab.wcf.article.content' => ['wcf' . $this->dbNo . '_article_content', 'articleContentID', 'articleID'],
            'com.woltlab.filebase.file.content' => ['filebase' . $this->dbNo . '_file_content', 'fileContentID', 'fileID'],
            'com.woltlab.filebase.version.content' => ['filebase' . $this->dbNo . '_file_version_content', 'versionContentID', 'versionID'],
        };

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add("content.{$contentIndexName} IN (?)", [$contentIDs]);

        $sql = "SELECT      content.{$contentIndexName} AS contentID, content.{$objectIndexName} AS objectID,
                            language.languageCode
                FROM        {$tableName} content
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = content.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());

        $contents = [];
        while ($row = $statement->fetchArray()) {
            $contents[$row['contentID']] = [
                'objectID' => $row['objectID'],
                'languageCode' => $row['languageCode'] ?? '',
            ];
        }

        return $contents;
    }

    public function countPages(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_page
                WHERE   pageType IN (?, ?, ?)
                    AND originIsSystem = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute(['text', 'html', 'tpl', 0]);

        return $statement->fetchSingleColumn();
    }

    public function exportPages(int $offset, int $limit): void
    {
        // get page ids
        $sql = "SELECT      pageID
                FROM        wcf" . $this->dbNo . "_page
                WHERE       pageType IN (?, ?, ?)
                        AND originIsSystem = ?
                ORDER BY    pageID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute(['text', 'html', 'tpl', 0]);
        $pageIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if ($pageIDs === []) {
            return;
        }

        // get page contents
        $contents = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('page_content.pageID IN (?)', [$pageIDs]);
        $sql = "SELECT  page_content.*,
                        (
                            SELECT  languageCode
                            FROM    wcf" . $this->dbNo . "_language
                            WHERE   languageID = page_content.languageID
                        ) AS languageCode
                FROM    wcf" . $this->dbNo . "_page_content page_content
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['pageID']])) {
                $contents[$row['pageID']] = [];
            }
            $contents[$row['pageID']][$row['languageCode'] ?? 0] = [
                'title' => $row['title'],
                'content' => $row['content'],
                'metaDescription' => $row['metaDescription'],
                'customURL' => $row['customURL'],
                'hasEmbeddedObjects' => $row['hasEmbeddedObjects'],
            ];
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('pageID IN (?)', [$pageIDs]);
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_page
                " . $conditionBuilder . "
                ORDER BY    pageID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['pageID']])) {
                continue;
            }

            $data = [
                'identifier' => $row['identifier'],
                'name' => $row['name'],
                'pageType' => $row['pageType'],
                'isDisabled' => $row['isDisabled'],
                'lastUpdateTime' => $row['lastUpdateTime'],
                'cssClassName' => $row['cssClassName'],
                'availableDuringOfflineMode' => $row['availableDuringOfflineMode'],
                'allowSpidersToIndex' => $row['allowSpidersToIndex'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.page')
                ->import(
                    $row['pageID'],
                    $data,
                    [
                        'contents' => $contents[$row['pageID']],
                    ]
                );
        }
    }

    public function countMediaCategories(): int
    {
        return $this->countCategories('com.woltlab.wcf.media.category');
    }

    public function exportMediaCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.wcf.media.category',
            'com.woltlab.wcf.media.category',
            $offset,
            $limit
        );
    }

    public function countMedia(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_media";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportMedia(int $offset, int $limit): void
    {
        // get media ids
        $sql = "SELECT      mediaID
                FROM        wcf" . $this->dbNo . "_media
                ORDER BY    mediaID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        $mediaIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if ($mediaIDs === []) {
            return;
        }

        // get media contents
        $contents = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('media_l10n.mediaID IN (?)', [$mediaIDs]);
        $sql = "SELECT  media_l10n.*,
                        (
                            SELECT  languageCode
                            FROM    wcf" . $this->dbNo . "_language
                            WHERE   languageID = media_l10n.languageID
                        ) AS languageCode
                FROM    wcf" . $this->dbNo . "_media_l10n media_l10n
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['mediaID']])) {
                $contents[$row['mediaID']] = [];
            }
            $contents[$row['mediaID']][$row['languageCode'] ?? 0] = [
                'title' => $row['title'],
                'caption' => $row['caption'],
                'altText' => $row['altText'],
            ];
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('media.mediaID IN (?)', [$mediaIDs]);
        $sql = "SELECT      media.*,
                            (
                                SELECT  languageCode
                                FROM    wcf" . $this->dbNo . "_language
                                WHERE   languageID = media.languageID
                            ) AS languageCode
                FROM        wcf" . $this->dbNo . "_media media
                " . $conditionBuilder . "
                ORDER BY    media.mediaID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $mediaRows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        // Media that has not been migrated to the upload API yet has no
        // `fileID` and uses the legacy storage.
        $files = $this->getFileLocations(
            \array_values(\array_filter(\array_column($mediaRows, 'fileID')))
        );

        foreach ($mediaRows as $row) {
            if (isset($row['fileID'], $files[$row['fileID']])) {
                ['location' => $fileLocation, 'filename' => $filename] = $files[$row['fileID']];
            } else {
                $fileLocation = $this->fileSystemPath . 'media_files/' . \substr($row['fileHash'], 0, 2) . '/' . $row['mediaID'] . '-' . $row['fileHash'];
                $filename = $row['filename'];
            }

            $data = [
                'categoryID' => $row['categoryID'],
                'filename' => $filename,
                'uploadTime' => $row['uploadTime'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'captionEnableHtml' => $row['captionEnableHtml'],
            ];

            $additionalData = [
                'fileLocation' => $fileLocation,
                'languageCode' => $row['languageCode'],
            ];
            if (isset($contents[$row['mediaID']])) {
                $additionalData['contents'] = $contents[$row['mediaID']];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.media')
                ->import(
                    $row['mediaID'],
                    $data,
                    $additionalData
                );
        }
    }

    public function countArticleCategories(): int
    {
        return $this->countCategories('com.woltlab.wcf.article.category');
    }

    public function exportArticleCategories(int $offset, int $limit): void
    {
        $this->exportCategories(
            'com.woltlab.wcf.article.category',
            'com.woltlab.wcf.article.category',
            $offset,
            $limit
        );
    }

    public function countArticles(): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_article";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();

        return $statement->fetchSingleColumn();
    }

    public function exportArticles(int $offset, int $limit): void
    {
        // get article ids
        $sql = "SELECT      articleID
                FROM        wcf" . $this->dbNo . "_article
                ORDER BY    articleID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        $articleIDs = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if ($articleIDs === []) {
            return;
        }

        // get article contents
        $contents = [];
        $contentIDs = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('article_content.articleID IN (?)', [$articleIDs]);
        $sql = "SELECT  article_content.*,
                        (
                            SELECT  languageCode
                            FROM    wcf" . $this->dbNo . "_language
                            WHERE   languageID = article_content.languageID
                        ) AS languageCode
                FROM    wcf" . $this->dbNo . "_article_content article_content
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['articleID']])) {
                $contents[$row['articleID']] = [];
            }
            $contents[$row['articleID']][$row['languageCode'] ?? 0] = [
                'title' => $row['title'],
                'teaser' => $row['teaser'],
                'content' => $row['content'],
                'imageID' => $row['imageID'],
                'teaserImageID' => $row['teaserImageID'],
                'hasEmbeddedObjects' => $row['hasEmbeddedObjects'],
                'metaTitle' => $row['metaTitle'],
                'metaDescription' => $row['metaDescription'],
            ];

            $contentIDs[$row['articleID']][$row['languageCode'] ?? 0] = $row['articleContentID'];
        }

        $tags = $this->getTags('com.woltlab.wcf.article', \array_merge(...\array_map(\array_values(...), $contentIDs)));
        foreach ($contents as $articleID => $data) {
            foreach ($data as $languageCode => $articleContent) {
                $contentID = $contentIDs[$articleID][$languageCode];
                $contents[$articleID][$languageCode]['tags'] = $tags[$contentID] ?? [];
            }
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('articleID IN (?)', [$articleIDs]);
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_article
                " . $conditionBuilder . "
                ORDER BY    articleID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['articleID']])) {
                continue;
            }

            $data = [
                'userID' => $row['userID'],
                'username' => $row['username'],
                'time' => $row['time'],
                'categoryID' => $row['categoryID'],
                'publicationStatus' => $row['publicationStatus'],
                'publicationDate' => $row['publicationDate'],
                'enableComments' => $row['enableComments'],
                'views' => $row['views'],
                'isDeleted' => $row['isDeleted'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.article')
                ->import(
                    $row['articleID'],
                    $data,
                    [
                        'contents' => $contents[$row['articleID']],
                    ]
                );
        }
    }

    public function countArticleAttachments(): int
    {
        return $this->countContentAttachments(
            'com.woltlab.wcf.article.content',
            'com.woltlab.wcf.article'
        );
    }

    public function exportArticleAttachments(int $offset, int $limit): void
    {
        $this->exportContentAttachments(
            'com.woltlab.wcf.article.content',
            'com.woltlab.wcf.article',
            'com.woltlab.wcf.article.attachment',
            $offset,
            $limit
        );
    }

    public function countArticleComments(): int
    {
        return $this->countComments('com.woltlab.wcf.articleComment');
    }

    public function exportArticleComments(int $offset, int $limit): void
    {
        // The comments belong to an article content, but the importer expects the
        // id of the article.
        $sql = "SELECT      comment.*, article_content.articleID
                FROM        wcf" . $this->dbNo . "_comment comment
                INNER JOIN  wcf" . $this->dbNo . "_article_content article_content
                ON          article_content.articleContentID = comment.objectID
                WHERE       comment.objectTypeID = ?
                ORDER BY    comment.commentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', 'com.woltlab.wcf.articleComment'),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['articleID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'message' => $row['message'],
                'time' => $row['time'],
                'enableHtml' => $row['enableHtml'],
                'isDisabled' => $row['isDisabled'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.article.comment')
                ->import($row['commentID'], $data);
        }
    }

    public function countArticleCommentResponses(): int
    {
        return $this->countCommentResponses('com.woltlab.wcf.articleComment');
    }

    public function exportArticleCommentResponses(int $offset, int $limit): void
    {
        $this->exportCommentResponses(
            'com.woltlab.wcf.articleComment',
            'com.woltlab.wcf.article.comment.response',
            $offset,
            $limit
        );
    }

    private function countComments(string $objectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_comment
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', $objectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    private function exportComments(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_comment
                WHERE       objectTypeID = ?
                ORDER BY    commentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', $objectType),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['objectID'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'message' => $row['message'],
                'time' => $row['time'],
                'enableHtml' => $row['enableHtml'],
                'isDisabled' => $row['isDisabled'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import($row['commentID'], $data);
        }
    }

    private function countCommentResponses(string $objectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_comment_response
                WHERE   commentID IN (
                            SELECT  commentID
                            FROM    wcf" . $this->dbNo . "_comment
                            WHERE   objectTypeID = ?
                        )";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', $objectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    private function exportCommentResponses(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_comment_response
                WHERE       commentID IN (
                                SELECT  commentID
                                FROM    wcf" . $this->dbNo . "_comment
                                WHERE   objectTypeID = ?
                            )
                ORDER BY    responseID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', $objectType),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'commentID' => $row['commentID'],
                'time' => $row['time'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'message' => $row['message'],
                'enableHtml' => $row['enableHtml'],
                'isDisabled' => $row['isDisabled'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import($row['responseID'], $data);
        }
    }

    private function countLikes(string $objectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_like
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.like.likeableObject', $objectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    private function exportLikes(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_like
                WHERE       objectTypeID = ?
                ORDER BY    likeID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.like.likeableObject', $objectType),
        ]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'objectID' => $row['objectID'],
                'objectUserID' => $row['objectUserID'],
                'userID' => $row['userID'],
                'likeValue' => $row['likeValue'],
                'time' => $row['time'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(0, $data);
        }
    }

    private function countAttachments(string $objectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_attachment
                WHERE   objectTypeID = ?
                    AND objectID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $objectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    private function exportAttachments(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      attachmentID, objectID, userID, downloads, lastDownloadTime, uploadTime, showOrder, fileID
                FROM        wcf" . $this->dbNo . "_attachment
                WHERE       objectTypeID = ?
                        AND objectID IS NOT NULL
                        AND fileID IS NOT NULL
                ORDER BY    attachmentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $objectType),
        ]);
        $attachments = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $files = $this->getFileLocations(\array_column($attachments, 'fileID'));

        foreach ($attachments as $attachment) {
            $file = $files[$attachment['fileID']] ?? null;
            if ($file === null) {
                continue;
            }

            $data = [
                'objectID' => $attachment['objectID'],
                'userID' => $attachment['userID'],
                'filename' => $file['filename'],
                'downloads' => $attachment['downloads'],
                'lastDownloadTime' => $attachment['lastDownloadTime'],
                'uploadTime' => $attachment['uploadTime'],
                'showOrder' => $attachment['showOrder'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(
                    $attachment['attachmentID'],
                    $data,
                    ['fileLocation' => $file['location']]
                );
        }
    }

    /**
     * Returns the names of the user options that exist in this system.
     *
     * @return list<string>
     */
    private function getExistingUserOptions(): array
    {
        $sql = "SELECT  optionName
                FROM    wcf1_user_option
                WHERE   optionName NOT LIKE ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute(['option%']);

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Returns the id of the default language of the imported system.
     */
    private function getDefaultLanguageID(): int
    {
        $sql = "SELECT  languageID
                FROM    wcf" . $this->dbNo . "_language
                WHERE   isDefault = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute([1]);

        return (int)$statement->fetchSingleColumn();
    }

    /**
     * Returns the version of a package in the imported system or `null` if the
     * package is not installed there.
     */
    private function getPackageVersion(string $package): ?string
    {
        $sql = "SELECT  packageVersion
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute([$package]);
        $version = $statement->fetchSingleColumn();

        return $version !== false ? $version : null;
    }

    /**
     * @param list<int> $objectIDs
     * @return array<int, list<string>> names of the tags by object id
     */
    private function getTags(string $objectType, array $objectIDs): array
    {
        $tags = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add(
            'tag_to_object.objectTypeID = ?',
            [$this->getObjectTypeID('com.woltlab.wcf.tagging.taggableObject', $objectType)]
        );
        $conditionBuilder->add(
            'tag_to_object.objectID IN (?)',
            [$objectIDs]
        );

        $sql = "SELECT      tag.name, tag_to_object.objectID
                FROM        wcf" . $this->dbNo . "_tag_to_object tag_to_object
                INNER JOIN  wcf" . $this->dbNo . "_tag tag
                ON          tag.tagID = tag_to_object.tagID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($tags[$row['objectID']])) {
                $tags[$row['objectID']] = [];
            }
            $tags[$row['objectID']][] = $row['name'];
        }

        return $tags;
    }

    /**
     * @param list<int> $objectIDs
     * @return array<int, list<int>> ids of the labels by object id
     */
    private function getLabels(string $objectType, array $objectIDs): array
    {
        $labels = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add(
            'objectTypeID = ?',
            [$this->getObjectTypeID('com.woltlab.wcf.label.object', $objectType)]
        );
        $conditionBuilder->add(
            'objectID IN (?)',
            [$objectIDs]
        );

        $sql = "SELECT  labelID, objectID
                FROM    wcf" . $this->dbNo . "_label_object
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($labels[$row['objectID']])) {
                $labels[$row['objectID']] = [];
            }
            $labels[$row['objectID']][] = $row['labelID'];
        }

        return $labels;
    }

    /**
     * Returns the id of an object type in the imported system or `null` if no
     * such object type exists.
     */
    private function getObjectTypeID(string $definitionName, string $objectTypeName): ?int
    {
        $sql = "SELECT  objectTypeID
                FROM    wcf" . $this->dbNo . "_object_type
                WHERE   objectType = ?
                    AND definitionID = (
                            SELECT  definitionID
                            FROM    wcf" . $this->dbNo . "_object_type_definition
                            WHERE   definitionName = ?
                        )";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute([
            $objectTypeName,
            $definitionName,
        ]);
        $objectTypeID = $statement->fetchSingleColumn();

        return $objectTypeID !== false ? $objectTypeID : null;
    }

    private function countCategories(string $objectType): int
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_category
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.category', $objectType),
        ]);

        return $statement->fetchSingleColumn();
    }

    private function exportCategories(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_category
                WHERE       objectTypeID = ?
                ORDER BY    parentCategoryID, categoryID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.category', $objectType),
        ]);
        $categories = $i18nValues = [];
        while ($row = $statement->fetchArray()) {
            $row['description'] = $row['description'] ?? '';

            $categories[$row['categoryID']] = [
                'title' => $row['title'],
                'description' => $row['description'],
                'parentCategoryID' => $row['parentCategoryID'],
                'showOrder' => $row['showOrder'],
                'time' => $row['time'],
                'isDisabled' => $row['isDisabled'],
            ];

            if (\str_starts_with($row['title'], 'wcf.category')) {
                $i18nValues[] = $row['title'];
            }
            if (\str_starts_with($row['description'], 'wcf.category')) {
                $i18nValues[] = $row['description'];
            }
            if ($row['additionalData'] !== null && @\unserialize($row['additionalData']) !== false) {
                $categories[$row['categoryID']]['additionalData'] = $row['additionalData'];
            }
        }

        $i18nValues = $this->getI18nValues($i18nValues);

        foreach ($categories as $categoryID => $categoryData) {
            $i18nData = [];
            if (isset($i18nValues[$categoryData['title']])) {
                $i18nData['title'] = $i18nValues[$categoryData['title']];
            }
            if (isset($i18nValues[$categoryData['description']])) {
                $i18nData['description'] = $i18nValues[$categoryData['description']];
            }

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(
                    $categoryID,
                    $categoryData,
                    ['i18n' => $i18nData]
                );
        }
    }

    /**
     * Returns the values of phrases in the imported system, grouped by the name of
     * the phrase and the id of the matching language in this system.
     *
     * @param list<string> $languageItems
     * @return array<string, array<int, string>>
     */
    private function getI18nValues(array $languageItems): array
    {
        if ($languageItems === []) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add("language_item.languageItem IN (?)", [$languageItems]);

        $sql = "SELECT      language_item.languageItem, language_item.languageItemValue, language.languageCode
                FROM        wcf" . $this->dbNo . "_language_item language_item
                INNER JOIN  wcf" . $this->dbNo . "_language language
                ON          language_item.languageID = language.languageID
                " . $conditions;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditions->getParameters());

        $i18nValues = [];
        while ($row = $statement->fetchArray()) {
            $language = LanguageFactory::getInstance()->getLanguageByCode($row['languageCode']);
            if ($language === null) {
                continue;
            }

            $i18nValues[$row['languageItem']][$language->languageID] = $row['languageItemValue'];
        }

        return $i18nValues;
    }

    /**
     * Returns a subselect for a column of a `*_l10n` table that prefers the
     * monolingual value, then the default language.
     */
    private function getL10nSelect(string $l10nTable, string $columnName, string $idColumn, string $tableAlias): string
    {
        return "(
            SELECT      {$columnName}
            FROM        {$l10nTable}
            WHERE       {$idColumn} = {$tableAlias}.{$idColumn}
                    AND {$columnName} IS NOT NULL
            ORDER BY    languageID IS NOT NULL,
                        languageID = (
                            SELECT  languageID
                            FROM    wcf{$this->dbNo}_language
                            WHERE   isDefault = 1
                        ) DESC,
                        languageID
            LIMIT       1
        )";
    }

    /**
     * Returns the installation directory of an application of the imported
     * system with a trailing slash.
     */
    private function getPackageDir(string $package): string
    {
        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute([$package]);

        return FileUtil::addTrailingSlash(
            FileUtil::getRealPath($this->fileSystemPath . $statement->fetchSingleColumn())
        );
    }

    /**
     * Returns the location and the original name of files in the imported system,
     * indexed by the id of the file.
     *
     * @param list<int> $fileIDs
     * @return array<int, array{location: string, filename: string}>
     */
    private function getFileLocations(array $fileIDs): array
    {
        if ($fileIDs === []) {
            return [];
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('fileID IN (?)', [$fileIDs]);

        $sql = "SELECT  fileID, fileHash, filename, fileExtension
                FROM    wcf" . $this->dbNo . "_file
                " . $conditionBuilder;

        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());

        $files = [];
        while ($row = $statement->fetchArray()) {
            /** @see File::isStaticFile() */
            $isStaticFile = $row['fileExtension'] !== 'bin';

            /** @see File::getPathname() */
            $folderA = \substr($row['fileHash'], 0, 2);
            $folderB = \substr($row['fileHash'], 2, 2);

            $files[$row['fileID']] = [
                'location' => \sprintf(
                    '%s_data/%s/files/%s/%s/%d-%s.%s',
                    $this->fileSystemPath,
                    $isStaticFile ? 'public' : 'private',
                    $folderA,
                    $folderB,
                    $row["fileID"],
                    $row["fileHash"],
                    $row["fileExtension"],
                ),
                'filename' => $row['filename'],
            ];
        }

        return $files;
    }
}
