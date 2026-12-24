<?php

namespace wcf\system\exporter;

use blog\system\BLOGCore;
use filebase\data\license\License;
use gallery\system\GALLERYCore;
use wcf\data\file\File;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\package\Package;
use wcf\data\package\PackageCache;
use wcf\data\user\option\UserOption;
use wcf\system\database\util\PreparedStatementConditionBuilder;
use wcf\system\importer\ImportHandler;
use wcf\system\language\LanguageFactory;
use wcf\system\WCF;
use wcf\util\FileUtil;

/**
 * Exporter for Burning Board 4.x
 *
 * @author  Marcel Werk
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 */
final class WBB4xExporter extends AbstractExporter
{
    /**
     * wcf installation number
     * @var integer
     */
    protected $dbNo = 0;

    /**
     * board cache
     * @var array
     */
    protected $boardCache = [];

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

    /**
     * @var string[]
     */
    protected $requiresFileAccess = [
        'com.woltlab.wcf.user.avatar',
        'com.woltlab.wcf.user.coverPhoto',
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
     * @inheritDoc
     */
    public function init()
    {
        parent::init();

        if (\preg_match('/^wcf(\d+)_$/', $this->databasePrefix, $match)) {
            $this->dbNo = $match[1];
        }

        // fix file system path
        if (!empty($this->fileSystemPath)) {
            if (
                !@\file_exists($this->fileSystemPath . 'lib/core.functions.php')
                && @\file_exists($this->fileSystemPath . 'wcf/lib/core.functions.php')
            ) {
                $this->fileSystemPath = $this->fileSystemPath . 'wcf/';
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getSupportedData()
    {
        $supportedData = [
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

        $gallery = PackageCache::getInstance()->getPackageByIdentifier('com.woltlab.gallery');
        if ($gallery && Package::compareVersion('2.1.0 Alpha 1', $gallery->packageVersion) != 1) {
            $supportedData['com.woltlab.gallery.image'] = [
                'com.woltlab.gallery.category',
                'com.woltlab.gallery.album',
                'com.woltlab.gallery.image.comment',
                'com.woltlab.gallery.image.like',
                'com.woltlab.gallery.image.marker',
            ];
        }

        return $supportedData;
    }

    /**
     * @inheritDoc
     */
    public function validateDatabaseAccess()
    {
        parent::validateDatabaseAccess();

        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_user";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
    }

    /**
     * @inheritDoc
     */
    public function validateFileAccess()
    {
        foreach ($this->requiresFileAccess as $item) {
            if (!\in_array($item, $this->selectedData)) {
                continue;
            }

            if (empty($this->fileSystemPath)) {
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

    /**
     * @inheritDoc
     */
    public function getQueue()
    {
        $queue = [];

        // user
        if (\in_array('com.woltlab.wcf.user', $this->selectedData)) {
            if (\in_array('com.woltlab.wcf.user.group', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.group';
                if (\in_array('com.woltlab.wcf.user.rank', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.user.rank';
                }
            }
            if (\in_array('com.woltlab.wcf.user.option', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.option';
            }
            $queue[] = 'com.woltlab.wcf.user';
            if (\in_array('com.woltlab.wcf.user.avatar', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.avatar';
            }
            if (\in_array('com.woltlab.wcf.user.coverPhoto', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.coverPhoto';
            }

            if (\in_array('com.woltlab.wcf.user.comment', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.comment';
                $queue[] = 'com.woltlab.wcf.user.comment.response';
            }

            if (\in_array('com.woltlab.wcf.user.follower', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.user.follower';
            }

            // conversation
            if ($this->getPackageVersion('com.woltlab.wcf.conversation')) {
                if (\in_array('com.woltlab.wcf.conversation', $this->selectedData)) {
                    if (\in_array('com.woltlab.wcf.conversation.label', $this->selectedData)) {
                        $queue[] = 'com.woltlab.wcf.conversation.label';
                    }

                    $queue[] = 'com.woltlab.wcf.conversation';
                    $queue[] = 'com.woltlab.wcf.conversation.message';
                    $queue[] = 'com.woltlab.wcf.conversation.user';

                    if (\in_array('com.woltlab.wcf.conversation.attachment', $this->selectedData)) {
                        $queue[] = 'com.woltlab.wcf.conversation.attachment';
                    }
                }
            }
        }

        // board
        if ($this->getPackageVersion('com.woltlab.wbb')) {
            if (\in_array('com.woltlab.wbb.board', $this->selectedData)) {
                $queue[] = 'com.woltlab.wbb.board';
                if (\in_array('com.woltlab.wcf.label', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.label';
                }
                $queue[] = 'com.woltlab.wbb.thread';
                $queue[] = 'com.woltlab.wbb.post';

                if (\in_array('com.woltlab.wbb.acl', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wbb.acl';
                }
                if (\in_array('com.woltlab.wbb.attachment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wbb.attachment';
                }
                if (\in_array('com.woltlab.wbb.watchedThread', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wbb.watchedThread';
                }
                if (\in_array('com.woltlab.wbb.poll', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wbb.poll';
                    $queue[] = 'com.woltlab.wbb.poll.option';
                    $queue[] = 'com.woltlab.wbb.poll.option.vote';
                }
                if (\in_array('com.woltlab.wbb.like', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wbb.like';
                }
            }
        }

        // smiley
        if (\in_array('com.woltlab.wcf.smiley', $this->selectedData)) {
            $queue[] = 'com.woltlab.wcf.smiley.category';
            $queue[] = 'com.woltlab.wcf.smiley';
        }

        // blog
        if ($this->getPackageVersion('com.woltlab.blog')) {
            if (\in_array('com.woltlab.blog.entry', $this->selectedData)) {
                $queue[] = 'com.woltlab.blog.blog';
                if (\in_array('com.woltlab.blog.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.blog.category';
                }
                $queue[] = 'com.woltlab.blog.entry';
                if (\in_array('com.woltlab.blog.entry.attachment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.blog.entry.attachment';
                }
                if (\in_array('com.woltlab.blog.entry.comment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.blog.entry.comment';
                    $queue[] = 'com.woltlab.blog.entry.comment.response';
                }
                if (\in_array('com.woltlab.blog.entry.like', $this->selectedData)) {
                    $queue[] = 'com.woltlab.blog.entry.like';
                }
            }
        }

        // gallery
        if ($this->getPackageVersion('com.woltlab.gallery')) {
            if (\in_array('com.woltlab.gallery.image', $this->selectedData)) {
                if (\in_array('com.woltlab.gallery.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.gallery.category';
                }
                if (\in_array('com.woltlab.gallery.album', $this->selectedData)) {
                    $queue[] = 'com.woltlab.gallery.album';
                }
                $queue[] = 'com.woltlab.gallery.image';
                if (\in_array('com.woltlab.gallery.image.comment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.gallery.image.comment';
                    $queue[] = 'com.woltlab.gallery.image.comment.response';
                }
                if (\in_array('com.woltlab.gallery.image.like', $this->selectedData)) {
                    $queue[] = 'com.woltlab.gallery.image.like';
                }
                if (\in_array('com.woltlab.gallery.image.marker', $this->selectedData)) {
                    $queue[] = 'com.woltlab.gallery.image.marker';
                }
            }
        }

        // calendar
        if ($this->getPackageVersion('com.woltlab.calendar')) {
            if (\in_array('com.woltlab.calendar.event', $this->selectedData)) {
                if (\in_array('com.woltlab.calendar.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.calendar.category';
                }
                $queue[] = 'com.woltlab.calendar.event';
                $queue[] = 'com.woltlab.calendar.event.date';
                if (\in_array('com.woltlab.calendar.event.attachment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.calendar.event.attachment';
                }
                if (\in_array('com.woltlab.calendar.event.date.comment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.calendar.event.date.comment';
                    $queue[] = 'com.woltlab.calendar.event.date.comment.response';
                }
                if (\in_array('com.woltlab.calendar.event.like', $this->selectedData)) {
                    $queue[] = 'com.woltlab.calendar.event.like';
                }
                if (\in_array('com.woltlab.calendar.event.date.participation', $this->selectedData)) {
                    $queue[] = 'com.woltlab.calendar.event.date.participation';
                }
            }
        }

        // filebase
        if ($this->getPackageVersion('com.woltlab.filebase')) {
            if (\in_array('com.woltlab.filebase.file', $this->selectedData)) {
                if (\in_array('com.woltlab.filebase.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.filebase.category';
                }
                if (\in_array('com.woltlab.filebase.license', $this->selectedData)) {
                    $queue[] = 'com.woltlab.filebase.license';
                }
                $queue[] = 'com.woltlab.filebase.file';
                $queue[] = 'com.woltlab.filebase.file.version';

                if (\in_array('com.woltlab.filebase.file.attachment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.filebase.file.attachment';
                    $queue[] = 'com.woltlab.filebase.file.version.attachment';
                }

                if (\in_array('com.woltlab.filebase.file.comment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.filebase.file.comment';
                    $queue[] = 'com.woltlab.filebase.file.comment.response';
                }
                if (\in_array('com.woltlab.filebase.file.like', $this->selectedData)) {
                    $queue[] = 'com.woltlab.filebase.file.like';
                    $queue[] = 'com.woltlab.filebase.file.version.like';
                }
            }
        }

        // cms pages, media, and articles
        if (\version_compare($this->getPackageVersion('com.woltlab.wcf'), '3.0.0 Alpha 1', '>=')) {
            if (\in_array('com.woltlab.wcf.page', $this->selectedData)) {
                $queue[] = 'com.woltlab.wcf.page';
            }
            if (\in_array('com.woltlab.wcf.media', $this->selectedData)) {
                if (\in_array('com.woltlab.wcf.media.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.media.category';
                }
                $queue[] = 'com.woltlab.wcf.media';
            }

            if (\in_array('com.woltlab.wcf.article', $this->selectedData)) {
                if (\in_array('com.woltlab.wcf.article.category', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.article.category';
                }

                $queue[] = 'com.woltlab.wcf.article';

                if (\in_array('com.woltlab.wcf.article.attachment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.article.attachment';
                }
                if (\in_array('com.woltlab.wcf.article.comment', $this->selectedData)) {
                    $queue[] = 'com.woltlab.wcf.article.comment';
                    $queue[] = 'com.woltlab.wcf.article.comment.response';
                }
            }
        }

        return $queue;
    }

    /**
     * @inheritDoc
     */
    public function getDefaultDatabasePrefix()
    {
        return 'wcf1_';
    }

    /**
     * Counts user groups.
     */
    public function countUserGroups()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_user_group";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports user groups.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportUserGroups($offset, $limit)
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
                'userOnlineMarking' => !empty($row['userOnlineMarking']) ? $row['userOnlineMarking'] : '',
                'showOnTeamPage' => !empty($row['showOnTeamPage']) ? $row['showOnTeamPage'] : 0,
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
                $i18nData['groupName'] = $i18nValues[$groupData['groupDescription']];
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

    /**
     * Counts users.
     */
    public function countUsers()
    {
        return $this->__getMaxID("wcf" . $this->dbNo . "_user", 'userID');
    }

    /**
     * Exports users.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportUsers($offset, $limit)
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
                'groupIDs' => $row['groupIDs'] ? \explode(',', $row['groupIDs']) : [],
                'languages' => $row['languageCodes'] ? \explode(',', $row['languageCodes']) : [],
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
            if ($newUserID) {
                $passwordUpdateStatement->execute([$row['password'], $newUserID]);
            }
        }
    }

    /**
     * Counts user ranks.
     */
    public function countUserRanks()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_user_rank";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports user ranks.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportUserRanks($offset, $limit)
    {
        // Since 6.3, the title is stored in the `*_l10n` table.
        $hasL10n = Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=');
        if ($hasL10n) {
            $columns = $this->getL10nSelect('wcf' . $this->dbNo . '_user_rank_l10n', 'rankTitle', 'rankID', 'user_rank') . " AS rankTitle,
                            (
                                SELECT  COUNT(*)
                                FROM    wcf" . $this->dbNo . "_user_rank_l10n
                                WHERE   rankID = user_rank.rankID
                                    AND isPristine = 0
                            ) AS modifiedTitles";
        } else {
            $columns = 'user_rank.rankTitle';
        }

        $sql = "SELECT      user_rank.*,
                            {$columns}
                FROM        wcf" . $this->dbNo . "_user_rank user_rank
                ORDER BY    user_rank.rankID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($row = $statement->fetchArray()) {
            // The importer recognizes the unmodified default ranks by the name
            // of their phrase and restores the title in all languages.
            if (
                $hasL10n
                && $row['modifiedTitles'] === 0
                && \preg_match('~^wcf\.user\.rank\.(administrator|moderator|user[0-5])$~', $row['l10nIdentifier'] ?? '')
            ) {
                $row['rankTitle'] = $row['l10nIdentifier'];
            }

            $data = [
                'groupID' => $row['groupID'],
                'requiredPoints' => $row['requiredPoints'],
                'rankTitle' => $row['rankTitle'] ?? '',
                'cssClassName' => $row['cssClassName'],
                // Since 6.3, the image is stored as a file, but the importer
                // only supports filenames relative to `images/rank/`.
                'rankImage' => $row['rankImage'] ?? '',
                'repeatImage' => $row['repeatImage'],
                'requiredGender' => $row['requiredGender'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.rank')
                ->import($row['rankID'], $data);
        }
    }

    /**
     * Counts followers.
     */
    public function countFollowers()
    {
        return $this->__getMaxID("wcf" . $this->dbNo . "_user_follow", 'followID');
    }

    /**
     * Exports followers.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFollowers($offset, $limit)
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

    /**
     * Counts profile comments.
     */
    public function countProfileComments()
    {
        return $this->countComments('com.woltlab.wcf.user.profileComment');
    }

    /**
     * Exports profile comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportProfileComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.wcf.user.profileComment',
            'com.woltlab.wcf.user.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts profile comment responses.
     */
    public function countProfileCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.wcf.user.profileComment');
    }

    /**
     * Exports profile comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportProfileCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.wcf.user.profileComment',
            'com.woltlab.wcf.user.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts user avatars.
     */
    public function countUserAvatars()
    {
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.2.0 Alpha 1', '>=')) {
            $sql = "SELECT   COUNT(*) as counter
                    FROM     wcf" . $this->dbNo . "_user
                    WHERE    avatarFileID IS NOT NULL";
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute();

            return $statement->fetchSingleColumn();
        }

        return $this->__getMaxID("wcf" . $this->dbNo . "_user_avatar", 'avatarID');
    }

    /**
     * Exports user avatars.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportUserAvatars($offset, $limit)
    {
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.2.0 Alpha 1', '>=')) {
            $this->exportUserAvatars62($offset, $limit);

            return;
        }

        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_user_avatar
                WHERE       avatarID BETWEEN ? AND ?
                ORDER BY    avatarID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $fileLocation = $this->fileSystemPath . 'images/avatars/' . \substr($row['fileHash'], 0, 2) . '/' . $row['avatarID'] . '-' . $row['fileHash'] . '.' . $row['avatarExtension'];

            $data = [
                'avatarName' => $row['avatarName'],
                'userID' => $row['userID'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wcf.user.avatar')
                ->import(
                    $row['avatarID'],
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    private function exportUserAvatars62(int $offset, int $limit): void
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
        if (!Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.2.0 Alpha 1', '>=')) {
            return 0;
        }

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

    /**
     * Counts user options.
     */
    public function countUserOptions()
    {
        // get existing option names
        $optionsNames = $this->getExistingUserOptions();

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('categoryName IN (
            SELECT  categoryName
            FROM    wcf' . $this->dbNo . '_user_option_category
            WHERE   parentCategoryName = ?
        )', ['profile']);
        if (!empty($optionsNames)) {
            $conditionBuilder->add('optionName NOT IN (?)', [$optionsNames]);
        }

        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_user_option
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        $row = $statement->fetchArray();

        return $row['count'] ? 1 : 0;
    }

    /**
     * Exports user options.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportUserOptions($offset, $limit)
    {
        // get existing option names
        $optionsNames = $this->getExistingUserOptions();

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('categoryName IN (
            SELECT  categoryName
            FROM    wcf' . $this->dbNo . '_user_option_category
            WHERE   parentCategoryName = ?
        )', ['profile']);
        if (!empty($optionsNames)) {
            $conditionBuilder->add('optionName NOT IN (?)', [$optionsNames]);
        }

        // Since 6.3, the titles are stored in the `*_l10n` table and the user
        // options use form options with a JSON-encoded configuration.
        $hasFormOptions = Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=');
        if ($hasFormOptions) {
            // Prefer the monolingual value, then the default language.
            $l10nSelect = "
                SELECT      %s
                FROM        wcf" . $this->dbNo . "_user_option_l10n
                WHERE       optionID = user_option.optionID
                ORDER BY    languageID IS NOT NULL,
                            languageID = (
                                SELECT  languageID
                                FROM    wcf" . $this->dbNo . "_language
                                WHERE   isDefault = 1
                            ) DESC,
                            languageID
                LIMIT       1";
            $nameSelect = \sprintf($l10nSelect, 'title');
            $descriptionSelect = \sprintf($l10nSelect, 'description');
        } else {
            $languageItemSelect = "
                SELECT  languageItemValue
                FROM    wcf" . $this->dbNo . "_language_item
                WHERE   languageItem = CONCAT('wcf.user.option.', user_option.optionName%s)
                    AND languageID = (
                            SELECT  languageID
                            FROM    wcf" . $this->dbNo . "_language
                            WHERE   isDefault = 1
                        )
                LIMIT   1";
            $nameSelect = \sprintf($languageItemSelect, '');
            $descriptionSelect = \sprintf($languageItemSelect, ", '.description'");
        }

        $sql = "SELECT  user_option.*,
                        ({$nameSelect}) AS name,
                        ({$descriptionSelect}) AS description
                FROM    wcf" . $this->dbNo . "_user_option user_option
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!self::isSupportedUserOptionType($row['optionType'])) {
                $row['optionType'] = 'textarea';
                $row['configuration'] = '';
            }

            $labeledUrl = null;
            if ($row['optionType'] === 'labeledUrl') {
                $labeledUrl = $row['labeledUrl'];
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
                'labeledUrl' => $labeledUrl,
            ];
            if ($hasFormOptions) {
                $data['configuration'] = $this->getUserOptionConfiguration($row['configuration'] ?? '');
            }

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

    /**
     * Counts conversation labels.
     */
    public function countConversationLabels()
    {
        return $this->__getMaxID("wcf" . $this->dbNo . "_conversation_label", 'labelID');
    }

    /**
     * Exports conversation labels.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportConversationLabels($offset, $limit)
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

    /**
     * Counts conversations.
     */
    public function countConversations()
    {
        return $this->__getMaxID("wcf" . $this->dbNo . "_conversation", 'conversationID');
    }

    /**
     * Exports conversations.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportConversations($offset, $limit)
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

    /**
     * Counts conversation messages.
     */
    public function countConversationMessages()
    {
        return $this->__getMaxID("wcf" . $this->dbNo . "_conversation_message", 'messageID');
    }

    /**
     * Exports conversation messages.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportConversationMessages($offset, $limit)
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

    /**
     * Counts conversation recipients.
     */
    public function countConversationUsers()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_conversation_to_user";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports conversation recipients.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportConversationUsers($offset, $limit)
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
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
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

    /**
     * Counts conversation attachments.
     */
    public function countConversationAttachments()
    {
        return $this->countAttachments('com.woltlab.wcf.conversation.message');
    }

    /**
     * Exports conversation attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportConversationAttachments($offset, $limit)
    {
        $this->exportAttachments(
            'com.woltlab.wcf.conversation.message',
            'com.woltlab.wcf.conversation.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts boards.
     */
    public function countBoards()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wbb" . $this->dbNo . "_board";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'] ? 1 : 0;
    }

    /**
     * Exports boards.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBoards($offset, $limit)
    {
        // Since 6.3, the texts are stored in the `*_l10n` table.
        $columns = '';
        $l10nValues = [];
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wbb'), '6.3.0 Alpha 1', '>=')) {
            foreach (['title', 'description', 'metaDescription'] as $columnName) {
                $columns .= ', ' . $this->getL10nSelect('wbb' . $this->dbNo . '_board_l10n', $columnName, 'boardID', 'board') . " AS {$columnName}";
            }
            $l10nValues = $this->getBoardL10nValues();
        }

        $sql = "SELECT      board.*{$columns}
                FROM        wbb" . $this->dbNo . "_board board
                ORDER BY    board.parentID, board.position";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $i18nValues = [];
        while ($row = $statement->fetchArray()) {
            $row['i18n'] = $l10nValues[$row['boardID']] ?? [];
            $row['title'] = $row['title'] ?? '';
            $row['description'] = $row['description'] ?? '';

            $this->boardCache[$row['parentID']][] = $row;

            if (\str_starts_with($row['title'], 'wbb.board.board')) {
                $i18nValues[] = $row['title'];
            }
            if (\str_starts_with($row['description'], 'wbb.board.board')) {
                $i18nValues[] = $row['description'];
            }
        }

        $i18nValues = $this->getI18nValues($i18nValues);
        if (!empty($i18nValues)) {
            foreach ($this->boardCache as &$boards) {
                foreach ($boards as &$board) {
                    if (isset($i18nValues[$board['title']])) {
                        $board['i18n']['title'] = $i18nValues[$board['title']];
                    }
                    if (isset($i18nValues[$board['description']])) {
                        $board['i18n']['description'] = $i18nValues[$board['description']];
                    }
                }
                unset($board);
            }
            unset($boards);
        }

        $this->exportBoardsRecursively();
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
     * Exports the boards recursively.
     *
     * @param   integer     $parentID
     */
    protected function exportBoardsRecursively($parentID = null)
    {
        if (!isset($this->boardCache[$parentID])) {
            return;
        }

        foreach ($this->boardCache[$parentID] as $board) {
            $data = [
                'parentID' => $board['parentID'],
                'position' => $board['position'],
                'boardType' => $board['boardType'],
                'title' => $board['title'],
                'description' => $board['description'],
                'descriptionUseHtml' => $board['descriptionUseHtml'],
                'externalURL' => $board['externalURL'],
                'time' => $board['time'],
                'metaDescription' => $board['metaDescription'] ?? '',
                'countUserPosts' => $board['countUserPosts'],
                'daysPrune' => $board['daysPrune'],
                'enableMarkingAsDone' => $board['enableMarkingAsDone'],
                'ignorable' => $board['ignorable'],
                'isClosed' => $board['isClosed'],
                'isInvisible' => $board['isInvisible'],
                'isPrivate' => $board['isPrivate'] ?? 0,
                'postsPerPage' => $board['postsPerPage'],
                'searchable' => $board['searchable'],
                'searchableForSimilarThreads' => $board['searchableForSimilarThreads'],
                'sortField' => $board['sortField'],
                'sortOrder' => $board['sortOrder'],
                'threadsPerPage' => $board['threadsPerPage'],
                'enableBestAnswer' => $board['enableBestAnswer'] ?? 0,
                'clicks' => $board['clicks'],
                'posts' => $board['posts'],
                'threads' => $board['threads'],
            ];

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.wbb.board')
                ->import(
                    $board['boardID'],
                    $data,
                    [
                        'i18n' => ($board['i18n'] ?? []),
                    ]
                );

            $this->exportBoardsRecursively($board['boardID']);
        }
    }

    /**
     * Counts threads.
     */
    public function countThreads()
    {
        return $this->__getMaxID("wbb" . $this->dbNo . "_thread", 'threadID');
    }

    /**
     * Exports threads.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportThreads($offset, $limit)
    {
        // get thread ids
        $threadIDs = $announcementIDs = [];
        $sql = "SELECT      threadID, isAnnouncement
                FROM        wbb" . $this->dbNo . "_thread
                WHERE       threadID BETWEEN ? AND ?
                ORDER BY    threadID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $threadIDs[] = $row['threadID'];
            if ($row['isAnnouncement']) {
                $announcementIDs[] = $row['threadID'];
            }
        }

        if (empty($threadIDs)) {
            return;
        }

        // get assigned boards (for announcements)
        $assignedBoards = [];
        if (!empty($announcementIDs)) {
            $conditionBuilder = new PreparedStatementConditionBuilder();
            $conditionBuilder->add('threadID IN (?)', [$announcementIDs]);

            $sql = "SELECT  boardID, threadID
                    FROM    wbb" . $this->dbNo . "_thread_announcement
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            while ($row = $statement->fetchArray()) {
                if (!isset($assignedBoards[$row['threadID']])) {
                    $assignedBoards[$row['threadID']] = [];
                }
                $assignedBoards[$row['threadID']][] = $row['boardID'];
            }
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
                'isAnnouncement' => $row['isAnnouncement'],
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
            if ($row['languageCode']) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (!empty($assignedBoards[$row['threadID']])) {
                $additionalData['assignedBoards'] = $assignedBoards[$row['threadID']];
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

    /**
     * Counts posts.
     */
    public function countPosts()
    {
        return $this->__getMaxID("wbb" . $this->dbNo . "_post", 'postID');
    }

    /**
     * Exports posts.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPosts($offset, $limit)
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

    /**
     * Counts post attachments.
     */
    public function countPostAttachments()
    {
        return $this->countAttachments('com.woltlab.wbb.post');
    }

    /**
     * Exports post attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPostAttachments($offset, $limit)
    {
        $this->exportAttachments(
            'com.woltlab.wbb.post',
            'com.woltlab.wbb.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts watched threads.
     */
    public function countWatchedThreads()
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.wbb'), '5.5.0 Alpha 1', '>=')) {
            $sql = "SELECT  COUNT(*) AS count
                    FROM    wbb" . $this->dbNo . "_thread_user_status";
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute();

            return $statement->fetchSingleColumn();
        } else {
            $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_user_object_watch
                WHERE   objectTypeID = ?";
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute([$this->getObjectTypeID('com.woltlab.wcf.user.objectWatch', 'com.woltlab.wbb.thread')]);

            return $statement->fetchSingleColumn();
        }
    }

    /**
     * Exports watched threads.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportWatchedThreads($offset, $limit)
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.wbb'), '5.5.0 Alpha 1', '>=')) {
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
        } else {
            $sql = "SELECT      *
                    FROM        wcf" . $this->dbNo . "_user_object_watch
                    WHERE       objectTypeID = ?
                    ORDER BY    watchID";
            $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
            $statement->execute([
                $this->getObjectTypeID('com.woltlab.wcf.user.objectWatch', 'com.woltlab.wbb.thread'),
            ]);
            while ($row = $statement->fetchArray()) {
                $data = [
                    'objectID' => $row['objectID'],
                    'userID' => $row['userID'],
                ];

                ImportHandler::getInstance()
                    ->getImporter('com.woltlab.wbb.watchedThread')
                    ->import(0, $data);
            }
        }
    }

    /**
     * Counts polls.
     */
    public function countPolls()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_poll
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.poll', 'com.woltlab.wbb.post'),
        ]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports polls.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPolls($offset, $limit)
    {
        // Since 6.3, the question is stored in the `*_l10n` table.
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=')) {
            $questionSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_poll_l10n', 'question', 'pollID', 'poll');
        } else {
            $questionSelect = 'poll.question';
        }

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

    /**
     * Counts poll options.
     */
    public function countPollOptions()
    {
        $sql = "SELECT  COUNT(*) AS count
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
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports poll options.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPollOptions($offset, $limit)
    {
        // Since 6.3, the option value is stored in the `*_l10n` table.
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=')) {
            $optionValueSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_poll_option_l10n', 'optionValue', 'optionID', 'poll_option');
        } else {
            $optionValueSelect = 'poll_option.optionValue';
        }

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

    /**
     * Counts poll option votes.
     */
    public function countPollOptionVotes()
    {
        $sql = "SELECT  COUNT(*) AS count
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
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports poll option votes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPollOptionVotes($offset, $limit)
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

    /**
     * Counts likes.
     */
    public function countPostLikes()
    {
        return $this->countLikes('com.woltlab.wbb.likeablePost');
    }

    /**
     * Exports likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPostLikes($offset, $limit)
    {
        $this->exportLikes(
            'com.woltlab.wbb.likeablePost',
            'com.woltlab.wbb.like',
            $offset,
            $limit
        );
    }

    /**
     * Counts labels.
     */
    public function countLabels()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_label";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'] ? 1 : 0;
    }

    /**
     * Exports labels.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportLabels($offset, $limit)
    {
        // get labels array($this->getObjectTypeID('com.woltlab.wcf.label.object', 'com.woltlab.wbb.thread'))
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
        // Since 6.3, the group name is stored in the `*_l10n` table.
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=')) {
            $groupNameSelect = $this->getL10nSelect('wcf' . $this->dbNo . '_label_group_l10n', 'groupName', 'groupID', 'label_group');
        } else {
            $groupNameSelect = 'label_group.groupName';
        }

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
            if (!isset($boardIDs[$row['groupID']])) {
                $boardIDs[$row['groupID']] = [];
            }
            $boardIDs[$row['groupID']][] = $row['objectID'];
        }

        if (!empty($labelGroups)) {
            $objectType = ObjectTypeCache::getInstance()
                ->getObjectTypeByName('com.woltlab.wcf.label.objectType', 'com.woltlab.wbb.board');

            foreach ($labelGroups as $labelGroup) {
                // import label group
                $data = [
                    'groupName' => $labelGroup['groupName'] ?? '',
                    'groupDescription' => $labelGroup['groupDescription'] ?? '',
                ];

                $additionalData = [
                    'objects' => [
                        $objectType->objectTypeID => !empty($boardIDs[$labelGroup['groupID']]) ? $boardIDs[$labelGroup['groupID']] : [],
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
                if (!empty($labels[$labelGroup['groupID']])) {
                    foreach ($labels[$labelGroup['groupID']] as $label) {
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
        }
    }

    /**
     * Counts ACLs.
     */
    public function countACLs()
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
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports ACLs.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportACLs($offset, $limit)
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
            if ($row['userID']) {
                $data['userID'] = $row['userID'];
            }
            if ($row['groupID']) {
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

    /**
     * Counts smilies.
     */
    public function countSmilies()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_smiley";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports smilies.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportSmilies($offset, $limit)
    {
        // Since 6.3, the title is stored in the `*_l10n` table.
        if (Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=')) {
            // Prefer the monolingual value, then the default language.
            $titleSelect = "(
                SELECT      smileyTitle
                FROM        wcf" . $this->dbNo . "_smiley_l10n
                WHERE       smileyID = smiley.smileyID
                        AND smileyTitle IS NOT NULL
                ORDER BY    languageID IS NOT NULL,
                            languageID = (
                                SELECT  languageID
                                FROM    wcf" . $this->dbNo . "_language
                                WHERE   isDefault = 1
                            ) DESC,
                            languageID
                LIMIT       1
            )";
        } else {
            $titleSelect = 'smiley.smileyTitle';
        }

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

    /**
     * Counts smiley categories.
     */
    public function countSmileyCategories()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_category
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.category', 'com.woltlab.wcf.bbcode.smiley'),
        ]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports smiley categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportSmileyCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.wcf.bbcode.smiley',
            'com.woltlab.wcf.smiley.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts blogs.
     */
    public function countBlogs()
    {
        if (
            \version_compare($this->getPackageVersion('com.woltlab.blog'), '2.1.0 Alpha 1', '>=')
            && \version_compare(BLOGCore::getInstance()->getPackage()->packageVersion, '2.1.0 Alpha 1', '>=')
        ) {
            return $this->__getMaxID("blog" . $this->dbNo . "_blog", 'blogID');
        }

        // version 2.0 does not support blogs
        return 0;
    }

    /**
     * Exports blogs.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogs($offset, $limit)
    {
        $sourceVersion62 = \version_compare(
            $this->getPackageVersion('com.woltlab.blog'),
            '6.2.0 Alpha 1',
            '>='
        );
        $sourceVersion52 = !$sourceVersion62 && \version_compare(
            $this->getPackageVersion('com.woltlab.blog'),
            '5.2.0 Alpha 1',
            '>='
        );

        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute(['com.woltlab.blog']);
        $packageDir = $statement->fetchColumn();
        $blogFilePath = FileUtil::getRealPath($this->fileSystemPath . '/' . $packageDir);

        $coverPhotoFiles = [];
        if ($sourceVersion52) {
            $sql = "SELECT      blog.*, language.languageCode, coverPhoto.fileExtension, coverPhoto.fileHash
                FROM        blog" . $this->dbNo . "_blog blog
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = blog.languageID
                LEFT JOIN   blog" . $this->dbNo . "_cover_photo coverPhoto
                ON          coverPhoto.coverPhotoID = blog.coverPhotoID
                WHERE       blog.blogID BETWEEN ? AND ?
                ORDER BY    blog.blogID";
        } else {
            if ($sourceVersion62) {
                $sql = "SELECT   coverPhotoFileID
                        FROM     blog" . $this->dbNo . "_blog
                        WHERE    blogID BETWEEN ? AND ?
                        ORDER BY blogID";
                $statement = $this->database->prepareUnmanaged($sql);
                $statement->execute([$offset + 1, $offset + $limit]);
                $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));
            }

            $sql = "SELECT      blog.*, language.languageCode
                FROM        blog" . $this->dbNo . "_blog blog
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = blog.languageID
                WHERE       blog.blogID BETWEEN ? AND ?
                ORDER BY    blog.blogID";
        }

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
            if ($row['languageCode']) {
                $additionalData['languageCode'] = $row['languageCode'];
            }

            if ($sourceVersion62) {
                if (!empty($row['coverPhotoFileID']) && isset($coverPhotoFiles[$row['coverPhotoFileID']])) {
                    ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                    $additionalData['coverPhotoLocation'] = $location;
                    $additionalData['coverPhotoFilename'] = $filename;
                }
            } elseif ($sourceVersion52 && $row['coverPhotoID']) {
                $additionalData['coverPhoto'] = $this->getCoverPhotoPath($blogFilePath, $row);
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

    /**
     * Counts blog categories.
     */
    public function countBlogCategories()
    {
        return $this->countCategories('com.woltlab.blog.category');
    }

    /**
     * Exports blog categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.blog.category',
            'com.woltlab.blog.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts blog entries.
     */
    public function countBlogEntries()
    {
        return $this->__getMaxID("blog" . $this->dbNo . "_entry", 'entryID');
    }

    /**
     * Exports blog entries.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogEntries($offset, $limit)
    {
        $sourceVersion21 = \version_compare(
            $this->getPackageVersion('com.woltlab.blog'),
            '2.1.0 Alpha 1',
            '>='
        );
        $destVersion21 = \version_compare(
            BLOGCore::getInstance()->getPackage()->packageVersion,
            '2.1.0 Alpha 1',
            '>='
        );
        $sourceVersion62 = \version_compare(
            $this->getPackageVersion('com.woltlab.blog'),
            '6.2.0 Alpha 1',
            '>='
        );
        $sourceVersion52 = !$sourceVersion62 && \version_compare(
            $this->getPackageVersion('com.woltlab.blog'),
            '5.2.0 Alpha 1',
            '>='
        );

        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute(['com.woltlab.blog']);
        $packageDir = $statement->fetchColumn();
        $blogFilePath = FileUtil::getRealPath($this->fileSystemPath . '/' . $packageDir);

        // get entry ids
        $entryIDs = [];
        $sql = "SELECT      entryID
                FROM        blog" . $this->dbNo . "_entry
                WHERE       entryID BETWEEN ? AND ?
                ORDER BY    entryID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $entryIDs[] = $row['entryID'];
        }

        if (empty($entryIDs)) {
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

        $coverPhotoFiles = [];
        if ($sourceVersion52) {
            $sql = "SELECT      entry.*, language.languageCode, coverPhoto.fileExtension, coverPhoto.fileHash
                    FROM        blog" . $this->dbNo . "_entry entry
                    LEFT JOIN   wcf" . $this->dbNo . "_language language
                    ON          language.languageID = entry.languageID
                    LEFT JOIN   blog" . $this->dbNo . "_cover_photo coverPhoto
                    ON          coverPhoto.coverPhotoID = entry.coverPhotoID
                    " . $conditionBuilder;
        } else {
            if ($sourceVersion62) {
                $sql = "SELECT entry.coverPhotoFileID
                        FROM   blog" . $this->dbNo . "_entry entry
                        " . $conditionBuilder;
                $statement = $this->database->prepareUnmanaged($sql);
                $statement->execute($conditionBuilder->getParameters());
                $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));
            }

            $sql = "SELECT      entry.*, language.languageCode
                    FROM        blog" . $this->dbNo . "_entry entry
                    LEFT JOIN   wcf" . $this->dbNo . "_language language
                    ON          language.languageID = entry.languageID
                    " . $conditionBuilder;
        }
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            if ($row['languageCode']) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (isset($tags[$row['entryID']])) {
                $additionalData['tags'] = $tags[$row['entryID']];
            }
            if (isset($categories[$row['entryID']])) {
                $additionalData['categories'] = $categories[$row['entryID']];
            }
            if ($sourceVersion62) {
                if (!empty($row['coverPhotoFileID']) && isset($coverPhotoFiles[$row['coverPhotoFileID']])) {
                    ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                    $additionalData['coverPhotoLocation'] = $location;
                    $additionalData['coverPhotoFilename'] = $filename;
                }
            } elseif ($sourceVersion52 && $row['coverPhotoID']) {
                $additionalData['coverPhoto'] = $this->getCoverPhotoPath($blogFilePath, $row);
            }

            $data = [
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
                'publicationDate' => $row['publicationDate'],
                'ipAddress' => $row['ipAddress'],
                'deleteTime' => $row['deleteTime'],
            ];

            if ($sourceVersion21 && $destVersion21) {
                $data['blogID'] = $row['blogID'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.blog.entry')
                ->import(
                    $row['entryID'],
                    $data,
                    $additionalData
                );
        }
    }

    private function getCoverPhotoPath(string $filePath, array $row): string
    {
        $coverPhotoID = $row['coverPhotoID'];
        $fileHash = $row["fileHash"];
        $fileExtension = $row["fileExtension"];
        $directory = \substr($fileHash, 0, 2);

        return "{$filePath}images/coverPhotos/{$directory}/{$coverPhotoID}-{$fileHash}.{$fileExtension}";
    }

    /**
     * Counts blog attachments.
     */
    public function countBlogAttachments()
    {
        return $this->countAttachments('com.woltlab.blog.entry');
    }

    /**
     * Exports blog attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogAttachments($offset, $limit)
    {
        $this->exportAttachments(
            'com.woltlab.blog.entry',
            'com.woltlab.blog.entry.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts blog comments.
     */
    public function countBlogComments()
    {
        return $this->countComments('com.woltlab.blog.entryComment');
    }

    /**
     * Exports blog comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.blog.entryComment',
            'com.woltlab.blog.entry.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts blog comment responses.
     */
    public function countBlogCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.blog.entryComment');
    }

    /**
     * Exports blog comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.blog.entryComment',
            'com.woltlab.blog.entry.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts blog entry likes.
     */
    public function countBlogEntryLikes()
    {
        return $this->countLikes('com.woltlab.blog.likeableEntry');
    }

    /**
     * Exports blog entry likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportBlogEntryLikes($offset, $limit)
    {
        $this->exportLikes('com.woltlab.blog.likeableEntry', 'com.woltlab.blog.entry.like', $offset, $limit);
    }

    /**
     * Counts gallery albums.
     */
    public function countGalleryAlbums()
    {
        return $this->__getMaxID("gallery" . $this->dbNo . "_album", 'albumID');
    }

    /**
     * Exports gallery albums.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryAlbums($offset, $limit)
    {
        $sourceVersion21 = \version_compare(
            $this->getPackageVersion('com.woltlab.gallery'),
            '2.1.0 Alpha 1',
            '>='
        );
        $destVersion21 = \version_compare(
            GALLERYCore::getInstance()->getPackage()->packageVersion,
            '2.1.0 Alpha 1',
            '>='
        );

        $sql = "SELECT      *
                FROM        gallery" . $this->dbNo . "_album
                WHERE       albumID BETWEEN ? AND ?
                ORDER BY    albumID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $data = [
                'userID' => $row['userID'],
                'username' => $row['username'] ?: '',
                'title' => $row['title'],
                'description' => $row['description'],
                'lastUpdateTime' => $row['lastUpdateTime'],
            ];

            if ($sourceVersion21 && $destVersion21) {
                $data['accessLevel'] = $row['accessLevel'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.gallery.album')
                ->import($row['albumID'], $data);
        }
    }

    /**
     * Counts gallery categories.
     */
    public function countGalleryCategories()
    {
        return $this->countCategories('com.woltlab.gallery.category');
    }

    /**
     * Exports gallery categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.gallery.category',
            'com.woltlab.gallery.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts gallery images.
     */
    public function countGalleryImages()
    {
        return $this->__getMaxID("gallery" . $this->dbNo . "_image", 'imageID');
    }

    /**
     * Exports gallery images.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryImages($offset, $limit)
    {
        $sourceVersion21 = \version_compare(
            $this->getPackageVersion('com.woltlab.gallery'),
            '2.1.0 Alpha 1',
            '>='
        );
        $destVersion21 = \version_compare(
            GALLERYCore::getInstance()->getPackage()->packageVersion,
            '2.1.0 Alpha 1',
            '>='
        );

        // build path to gallery image directories
        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute(['com.woltlab.gallery']);
        $packageDir = $statement->fetchColumn();
        $imageFilePath = FileUtil::getRealPath($this->fileSystemPath . '/' . $packageDir);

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

            // Since 6.3, the files are stored using the upload API.
            if (isset($row['fileID'])) {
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
            ];

            if ($sourceVersion21 && $destVersion21) {
                $images[$row['imageID']] = \array_merge(
                    $images[$row['imageID']],
                    [
                        'enableHtml' => $row['enableHtml'],
                        'rawExifData' => $row['rawExifData'],
                        'hasEmbeddedObjects' => $row['hasEmbeddedObjects'],
                        'hasMarkers' => $row['hasMarkers'],
                        'showOrder' => $row['showOrder'],
                        'hasOriginalWatermark' => $row['hasOriginalWatermark'],
                    ]
                );
            }
        }

        if (empty($imageIDs)) {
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

        foreach ($images as $imageID => $imageData) {
            $file = $files[$fileIDs[$imageID] ?? 0] ?? null;
            if ($file !== null) {
                $fileLocation = $file['location'];
                $imageData['filename'] = $file['filename'];
                $imageData['fileExtension'] = \pathinfo($file['filename'], \PATHINFO_EXTENSION);
            } else {
                $fileLocation = $imageFilePath . '/userImages/' . \substr($imageData['fileHash'], 0, 2) . '/' . $imageID . '-' . $imageData['fileHash'] . '.' . $imageData['fileExtension'];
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

    /**
     * Counts gallery image markers.
     */
    public function countGalleryImageMarkers()
    {
        if (
            \version_compare($this->getPackageVersion('com.woltlab.gallery'), '2.1.0 Alpha 1', '>=')
            && \version_compare(GALLERYCore::getInstance()->getPackage()->packageVersion, '2.1.0 Alpha 1', '>=')
        ) {
            return $this->__getMaxID("gallery" . $this->dbNo . "_image_marker", 'markerID');
        }

        // version 2.0 does not support image markers
        return 0;
    }

    /**
     * Exports gallery image markers.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryImageMarkers($offset, $limit)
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

    /**
     * Counts gallery comments.
     */
    public function countGalleryComments()
    {
        return $this->countComments('com.woltlab.gallery.imageComment');
    }

    /**
     * Exports gallery comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.gallery.imageComment',
            'com.woltlab.gallery.image.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts gallery comment responses.
     */
    public function countGalleryCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.gallery.imageComment');
    }

    /**
     * Exports gallery comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.gallery.imageComment',
            'com.woltlab.gallery.image.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts gallery image likes.
     */
    public function countGalleryImageLikes()
    {
        return $this->countLikes('com.woltlab.gallery.likeableImage');
    }

    /**
     * Exports gallery image likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportGalleryImageLikes($offset, $limit)
    {
        $this->exportLikes('com.woltlab.gallery.likeableImage', 'com.woltlab.gallery.image.like', $offset, $limit);
    }

    /**
     * Counts calendar events.
     */
    public function countCalendarEvents()
    {
        return $this->__getMaxID("calendar" . $this->dbNo . "_event", 'eventID');
    }

    /**
     * Exports calendar events.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEvents($offset, $limit)
    {
        // get event ids
        $eventIDs = [];
        $sql = "SELECT      eventID
                FROM        calendar" . $this->dbNo . "_event
                WHERE       eventID BETWEEN ? AND ?
                ORDER BY    eventID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $eventIDs[] = $row['eventID'];
        }

        if (empty($eventIDs)) {
            return;
        }

        $sourceVersion52 = \version_compare(
            $this->getPackageVersion('com.woltlab.calendar'),
            '5.2.0 Alpha 1',
            '>='
        );

        $coverPhotoFiles = [];
        if (\version_compare($this->getPackageVersion('com.woltlab.calendar'), '6.2.0 Alpha 1', '>=')) {
            $conditionBuilder = new PreparedStatementConditionBuilder();
            $conditionBuilder->add('eventID IN (?)', [$eventIDs]);
            $conditionBuilder->add('coverPhotoFileID IS NOT NULL');

            $sql = "SELECT coverPhotoFileID
                    FROM   calendar" . $this->dbNo . "_event
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            $coverPhotoFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));
        }

        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute(['com.woltlab.calendar']);
        $packageDir = $statement->fetchColumn();
        $calendarFilePath = FileUtil::getRealPath($this->fileSystemPath . '/' . $packageDir);

        // get tags
        $tags = $this->getTags('com.woltlab.calendar.event', $eventIDs);

        // get categories
        $categories = [];
        if (\version_compare($this->getPackageVersion('com.woltlab.calendar'), '3.0.0 Alpha 1', '<')) {
            // 2.x
            $conditionBuilder = new PreparedStatementConditionBuilder();
            $conditionBuilder->add('eventID IN (?)', [$eventIDs]);

            $sql = "SELECT  *
                    FROM    calendar" . $this->dbNo . "_event_to_category
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            while ($row = $statement->fetchArray()) {
                if (!isset($categories[$row['eventID']])) {
                    $categories[$row['eventID']] = [];
                }
                $categories[$row['eventID']][] = $row['categoryID'];
            }
        }

        // get event
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('event.eventID IN (?)', [$eventIDs]);
        // The legacy cover photos have been removed in 6.3.
        $hasLegacyCoverPhotos = $sourceVersion52
            && Package::compareVersion($this->getPackageVersion('com.woltlab.calendar'), '6.3.0 Alpha 1', '<');
        if ($hasLegacyCoverPhotos) {
            $sql = "SELECT      event.*, language.languageCode, coverPhoto.fileExtension, coverPhoto.fileHash
                FROM        calendar" . $this->dbNo . "_event event
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = event.languageID
                LEFT JOIN   calendar" . $this->dbNo . "_cover_photo coverPhoto
                ON          coverPhoto.coverPhotoID = event.coverPhotoID
                " . $conditionBuilder;
        } else {
            $sql = "SELECT      event.*, language.languageCode
                FROM        calendar" . $this->dbNo . "_event event
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = event.languageID
                " . $conditionBuilder;
        }
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            if ($row['languageCode']) {
                $additionalData['languageCode'] = $row['languageCode'];
            }
            if (isset($tags[$row['eventID']])) {
                $additionalData['tags'] = $tags[$row['eventID']];
            }

            $data = [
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
                ...$this->getEventDateData($row),
            ];

            if (\version_compare($this->getPackageVersion('com.woltlab.calendar'), '3.0.0 Alpha 1', '<')) {
                // 2.x
                if (isset($categories[$row['eventID']])) {
                    $additionalData['categories'] = $categories[$row['eventID']];
                }
            } else {
                // 3.0+
                $data['categoryID'] = $row['categoryID'];
            }
            if ($sourceVersion52) {
                if (!empty($row['coverPhotoFileID']) && isset($coverPhotoFiles[$row['coverPhotoFileID']])) {
                    // since 6.2.0
                    ['location' => $location, 'filename' => $filename] = $coverPhotoFiles[$row['coverPhotoFileID']];
                    $additionalData['coverPhotoLocation'] = $location;
                    $additionalData['coverPhotoFilename'] = $filename;
                } elseif (!empty($row['coverPhotoID'])) {
                    // before 6.2.0
                    $additionalData['coverPhotoLocation'] = $this->getCoverPhotoPath($calendarFilePath, $row);
                }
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

    private function getEventDateData(array $row): array
    {
        if (!empty($row['eventDate'])) {
            $eventDate = @\unserialize($row['eventDate']);
            if (\is_array($eventDate)) {
                $row = $eventDate;
            }
        }

        $repeatWeeklyByDay = $row['repeatWeeklyByDay'] ?? [];
        if (\is_array($repeatWeeklyByDay)) {
            $repeatWeeklyByDay = \implode(',', $repeatWeeklyByDay);
        }

        $repeatEndDate = $row['repeatEndDate'] ?? null;
        if ($repeatEndDate > 2_147_483_647) {
            $repeatEndDate = 2_147_483_647;
        }

        return [
            'isFullDay' => !empty($row['isFullDay']) ? 1 : 0,
            'firstDayOfWeek' => \intval($row['firstDayOfWeek'] ?? 0),
            'startTime' => $row['startTime'] ?? 0,
            'endTime' => $row['endTime'] ?? 0,
            'timezone' => !empty($row['timezone']) ? $row['timezone'] : 'UTC',
            'repeatType' => !empty($row['repeatType']) ? $row['repeatType'] : null,
            'repeatWeeklyByDay' => $repeatWeeklyByDay,
            'repeatMonthlyByMonthDay' => $row['repeatMonthlyByMonthDay'] ?? 1,
            'repeatMonthlyDayOffset' => $row['repeatMonthlyDayOffset'] ?? 1,
            'repeatMonthlyByWeekDay' => $row['repeatMonthlyByWeekDay'] ?? 1,
            'repeatYearlyByMonthDay' => $row['repeatYearlyByMonthDay'] ?? 1,
            'repeatYearlyDayOffset' => $row['repeatYearlyDayOffset'] ?? 1,
            'repeatYearlyByWeekDay' => $row['repeatYearlyByWeekDay'] ?? 1,
            // `repeatYearlyByMonthDom` is the pre-6.2 key for `yearlyByDayOfMonth`
            'repeatYearlyByMonth' => $row['repeatYearlyByMonth'] ?? $row['repeatYearlyByMonthDom'] ?? 1,
            'repeatEndType' => $row['repeatEndType'] ?? 'unlimited',
            'repeatInterval' => $row['repeatInterval'] ?? 1,
            'repeatEndCount' => $row['repeatEndCount'] ?? 1000,
            'repeatEndDate' => $repeatEndDate,
        ];
    }

    /**
     * Counts calendar event dates.
     */
    public function countCalendarEventDates()
    {
        return $this->__getMaxID("calendar" . $this->dbNo . "_event_date", 'eventDateID');
    }

    /**
     * Exports calendar event dates.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEventDates($offset, $limit)
    {
        $sourceVersion31 = \version_compare(
            $this->getPackageVersion('com.woltlab.calendar'),
            '3.1.0 Alpha 1',
            '>='
        );
        $sourceVersion52 = \version_compare(
            $this->getPackageVersion('com.woltlab.calendar'),
            '5.2.0 Alpha 1',
            '>='
        );
        $sourceVersion54 = \version_compare(
            $this->getPackageVersion('com.woltlab.calendar'),
            '5.4.0 Alpha 1',
            '>='
        );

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
            ];

            if ($sourceVersion31) {
                // since 3.1.0
                $data['cancelTime'] = $row['cancelTime'];
            }
            if ($sourceVersion52) {
                // since 5.2.0, `EventDateImporter` does not map this user id
                $data['canceledByUserID'] = ImportHandler::getInstance()
                    ->getNewID('com.woltlab.wcf.user', $row['canceledByUserID']);
                $data['canceledByUsername'] = $row['canceledByUsername'];
            }
            if ($sourceVersion54) {
                // since 5.4.0
                $data['cancelReason'] = $row['cancelReason'];
            }

            ImportHandler::getInstance()
                ->getImporter('com.woltlab.calendar.event.date')
                ->import($row['eventDateID'], $data);
        }
    }

    /**
     * Counts calendar event date participations.
     */
    public function countCalendarEventDateParticipation()
    {
        return $this->__getMaxID("calendar" . $this->dbNo . "_event_date_participation", 'participationID');
    }

    /**
     * Exports calendar event date participations.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEventDateParticipation($offset, $limit)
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

    /**
     * Counts calendar categories.
     */
    public function countCalendarCategories()
    {
        return $this->countCategories('com.woltlab.calendar.category');
    }

    /**
     * Exports calendar categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.calendar.category',
            'com.woltlab.calendar.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts calendar attachments.
     */
    public function countCalendarAttachments()
    {
        return $this->countAttachments('com.woltlab.calendar.event');
    }

    /**
     * Exports calendar attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarAttachments($offset, $limit)
    {
        $this->exportAttachments(
            'com.woltlab.calendar.event',
            'com.woltlab.calendar.event.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts calendar event comments.
     */
    public function countCalendarEventDateComments()
    {
        return $this->countComments('com.woltlab.calendar.eventDateComment');
    }

    /**
     * Exports calendar event comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEventDateComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.calendar.eventDateComment',
            'com.woltlab.calendar.event.date.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts calendar event comment responses.
     */
    public function countCalendarEventDateCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.calendar.eventDateComment');
    }

    /**
     * Exports calendar event comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEventDateCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.calendar.eventDateComment',
            'com.woltlab.calendar.event.date.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts calendar event likes.
     */
    public function countCalendarEventLikes()
    {
        return $this->countLikes('com.woltlab.calendar.likeableEvent');
    }

    /**
     * Exports gallery image likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportCalendarEventLikes($offset, $limit)
    {
        $this->exportLikes(
            'com.woltlab.calendar.likeableEvent',
            'com.woltlab.calendar.event.like',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebase categories.
     */
    public function countFilebaseCategories()
    {
        return $this->countCategories('com.woltlab.filebase.category');
    }

    /**
     * Exports filebase categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.filebase.category',
            'com.woltlab.filebase.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebase licenses.
     */
    public function countFilebaseLicenses()
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '2.1.0 Alpha 1', '>=')) {
            return $this->__getMaxID("filebase" . $this->dbNo . "_license", 'licenseID');
        }

        return 0;
    }

    /**
     * Exports filebase licenses.
     *
     * @param int $offset
     * @param int $limit
     */
    public function exportFilebaseLicenses($offset, $limit)
    {
        // license support was added in 2.1.x
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '2.1.0 Alpha 1', '<')) {
            return;
        }

        $sql = "SELECT      *
                FROM        filebase" . $this->dbNo . "_license
                WHERE       licenseID BETWEEN ? AND ?
                ORDER BY    licenseID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);

        $sql = "SELECT      language_item.languageItemValue, language.languageCode
                FROM        wcf" . $this->dbNo . "_language_item language_item
                LEFT JOIN   wcf" . $this->dbNo . "_language language ON (language.languageID = language_item.languageID)
                WHERE       language_item.languageItem = ?";
        $languageStatement = $this->database->prepareUnmanaged($sql);

        // Since 6.3, the license text is stored in the `*_l10n` table, a
        // `languageID` of `NULL` denotes a monolingual value.
        $hasL10n = Package::compareVersion($this->getPackageVersion('com.woltlab.filebase'), '6.3.0 Alpha 1', '>=');
        if ($hasL10n) {
            $sql = "SELECT      l10n.languageID, l10n.text, language.languageCode
                    FROM        filebase" . $this->dbNo . "_license_l10n l10n
                    LEFT JOIN   wcf" . $this->dbNo . "_language language ON (language.languageID = l10n.languageID)
                    WHERE       l10n.licenseID = ?";
            $l10nStatement = $this->database->prepareUnmanaged($sql);
        }

        while ($row = $statement->fetchArray()) {
            $additionalData = [];
            $data = [
                'licenseName' => $row['licenseName'],
                'licenseURL' => $row['licenseURL'],
                'licenseType' => License::LICENSE_TYPE_URL,
            ];
            if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '5.2.0 Alpha 1', '>=')) {
                // support licenseType `text`
                if ($row['licenseType'] === License::LICENSE_TYPE_TEXT && $hasL10n) {
                    $data['licenseType'] = License::LICENSE_TYPE_TEXT;

                    $l10nStatement->execute([$row['licenseID']]);
                    while ($l10nRow = $l10nStatement->fetchArray()) {
                        if ($l10nRow['languageID'] === null) {
                            $data['licenseText'] = $l10nRow['text'];
                        } elseif ($l10nRow['languageCode'] !== null) {
                            $additionalData['licenseText'][$l10nRow['languageCode']] = $l10nRow['text'];
                        }
                    }
                } elseif ($row['licenseType'] === License::LICENSE_TYPE_TEXT) {
                    $data['licenseType'] = License::LICENSE_TYPE_TEXT;
                    $data['licenseText'] = $row['licenseText'];

                    // load multi-language license text
                    if (\preg_match('~^filebase\.file\.license\d+\.licenseText$~', $data['licenseText'])) {
                        $languageStatement->execute([$data['licenseText']]);
                        while ($languageRow = $languageStatement->fetchArray()) {
                            $additionalData['licenseText'][$languageRow['languageCode']] = $languageRow['languageItemValue'];
                        }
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

    /**
     * Counts filebase files.
     */
    public function countFilebaseFiles()
    {
        return $this->__getMaxID("filebase" . $this->dbNo . "_file", 'fileID');
    }

    /**
     * Exports filebase files from 5.2 or lower.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFiles($offset, $limit)
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '5.3.0 Alpha 1', '>=')) {
            $this->exportFilebaseFiles53($offset, $limit);

            return;
        }

        // get file ids
        $fileIDs = [];
        $sql = "SELECT      fileID
                FROM        filebase" . $this->dbNo . "_file
                WHERE       fileID BETWEEN ? AND ?
                ORDER BY    fileID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $fileIDs[] = $row['fileID'];
        }
        if (empty($fileIDs)) {
            return;
        }

        // get tags
        $tags = $this->getTags('com.woltlab.filebase.file', $fileIDs);

        // get categories
        $categories = [];
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '3.0.0 Alpha 1', '<')) {
            // 2.x
            $conditionBuilder = new PreparedStatementConditionBuilder();
            $conditionBuilder->add('fileID IN (?)', [$fileIDs]);

            $sql = "SELECT  *
                    FROM    filebase" . $this->dbNo . "_file_to_category
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            while ($row = $statement->fetchArray()) {
                if (!isset($categories[$row['fileID']])) {
                    $categories[$row['fileID']] = [];
                }
                $categories[$row['fileID']][] = $row['categoryID'];
            }
        }

        // get files
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('file.fileID IN (?)', [$fileIDs]);
        $sql = "SELECT      file.*, language.languageCode
                FROM        filebase" . $this->dbNo . "_file file
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = file.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $contents = [
                ($row['languageCode'] ?: '') => [
                    'subject' => $row['subject'],
                    'teaser' => $row['teaser'],
                    'message' => $row['message'],
                    'tags' => $tags[$row['fileID']] ?? [],
                ],
            ];

            $this->exportFilebaseFilesHelper(
                $row,
                $contents,
                $categories[$row['fileID']] ?? [$row['categoryID']]
            );
        }
    }

    /**
     * Exports filebase files from 5.3+.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFiles53($offset, $limit)
    {
        // get file ids
        $fileIDs = [];
        $sql = "SELECT      fileID
                FROM        filebase" . $this->dbNo . "_file
                WHERE       fileID BETWEEN ? AND ?
                ORDER BY    fileID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $fileIDs[] = $row['fileID'];
        }
        if (empty($fileIDs)) {
            return;
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('fileID IN (?)', [$fileIDs]);

        $coreFiles = [];
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '6.1.0 Alpha 1', '>=')) {
            $sql = "SELECT fileIconID
                    FROM   filebase" . $this->dbNo . "_file
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            $coreFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));
        }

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
            $fileContents[$row['fileID']][$row['languageCode'] ?: ''] = $row;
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
                    $contents[$languageCode ?: ''] = [
                        'subject' => $fileContent['subject'],
                        'teaser' => $fileContent['teaser'],
                        'message' => $fileContent['message'],
                        'tags' => $tags[$fileContent['fileContentID']] ?? [],
                    ];
                }
            }

            $this->exportFilebaseFilesHelper($row, $contents, [$row['categoryID']], $coreFiles);
        }
    }

    protected function exportFilebaseFilesHelper(
        array $row,
        array $contents = [],
        array $categories = [],
        array $coreFiles = []
    ) {
        $additionalData = [
            'contents' => $contents,
        ];

        $data = [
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
            'licenseID' => $row['licenseID'] ?? null,
            'licenseName' => ($row['licenseName'] ?? ''),
            'licenseType' => ($row['licenseType'] ?? 'predefined'),
            'licenseURL' => ($row['licenseURL'] ?? ''),
            'licenseText' => ($row['licenseText'] ?? ''),
            'downloads' => $row['downloads'],
            'isFeatured' => $row['isFeatured'],
            'lastChangeTime' => $row['lastChangeTime'],
        ];

        // file icon
        if (!empty($row['fileIconID']) && isset($coreFiles[$row['fileIconID']])) {
            // since 6.1.0
            ['location' => $location, 'filename' => $filename] = $coreFiles[$row['fileIconID']];
            $additionalData['iconLocation'] = $location;
            $additionalData['iconFilename'] = $filename;
        } elseif (!empty($row['iconHash'])) {
            // before 6.1.0
            $data['iconHash'] = $row['iconHash'];
            $data['iconExtension'] = $row['iconExtension'];
            $additionalData['iconLocation'] = $this->getFilebaseDir() . 'images/file/' . \substr($row['iconHash'], 0, 2) . '/' . $row['fileID'] . '.' . $row['iconExtension'];
        }
        if (!empty($row['fontAwesomeIcon'])) {
            $data['fontAwesomeIcon'] = $row['fontAwesomeIcon'];
        }

        if (!empty($categories)) {
            if (\count($categories) == 1) {
                $data['categoryID'] = \reset($categories);
            } else {
                $additionalData['categories'] = $categories;
            }
        }

        ImportHandler::getInstance()
            ->getImporter('com.woltlab.filebase.file')
            ->import(
                $row['fileID'],
                $data,
                $additionalData
            );
    }

    /**
     * Counts filebase file versions.
     */
    public function countFilebaseFileVersions()
    {
        return $this->__getMaxID("filebase" . $this->dbNo . "_file_version", 'versionID');
    }

    /**
     * Exports filebase file versions from 5.2 or lower.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileVersions($offset, $limit)
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '5.3.0 Alpha 1', '>=')) {
            $this->exportFilebaseFileVersions53($offset, $limit);

            return;
        }

        $sql = "SELECT      file_version.*, language.languageCode
                FROM        filebase" . $this->dbNo . "_file_version file_version
                LEFT JOIN   filebase" . $this->dbNo . "_file file
                ON          file.fileID = file_version.fileID
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = file.languageID
                WHERE       file_version.versionID BETWEEN ? AND ?
                ORDER BY    file_version.versionID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $contents[$row['languageCode'] ?: ''] = [
                'description' => $row['description'],
            ];

            $this->exportFilebaseFileVersionsHelper($row, $contents);
        }
    }

    /**
     * Exports filebase file versions from 5.3+.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileVersions53($offset, $limit)
    {
        // get version ids
        $versionIDs = [];
        $sql = "SELECT      versionID
                FROM        filebase" . $this->dbNo . "_file_version
                WHERE       versionID BETWEEN ? AND ?
                ORDER BY    versionID";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([$offset + 1, $offset + $limit]);
        while ($row = $statement->fetchArray()) {
            $versionIDs[] = $row['versionID'];
        }
        if (empty($versionIDs)) {
            return;
        }

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('versionID IN (?)', [$versionIDs]);

        $coreFiles = [];
        if (\version_compare($this->getPackageVersion('com.woltlab.filebase'), '6.1.0 Alpha 1', '>=')) {
            $sql = "SELECT coreFileID
                    FROM   filebase" . $this->dbNo . "_file_version
                    " . $conditionBuilder;
            $statement = $this->database->prepareUnmanaged($sql);
            $statement->execute($conditionBuilder->getParameters());
            $coreFiles = $this->getFileLocations($statement->fetchAll(\PDO::FETCH_COLUMN));
        }

        // get version contents
        $versionContents = [];
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('versionID IN (?)', [$versionIDs]);
        $sql = "SELECT      version_content.*, language.languageCode
                FROM        filebase" . $this->dbNo . "_file_version_content version_content
                LEFT JOIN   wcf" . $this->dbNo . "_language language
                ON          language.languageID = version_content.languageID
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            $versionContents[$row['versionID']][$row['languageCode'] ?: ''] = $row;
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
                    $contents[$languageCode ?: ''] = [
                        'description' => $versionContent['description'],
                    ];
                }
            }

            $this->exportFilebaseFileVersionsHelper($row, $contents, $coreFiles);
        }
    }

    protected function exportFilebaseFileVersionsHelper(array $row, array $contents = [], array $coreFiles = [])
    {
        $data = [
            'fileID' => $row['fileID'],
            'versionNumber' => $row['versionNumber'],
            'filename' => $row['filename'],
            'filesize' => $row['filesize'],
            'fileType' => $row['fileType'],
            'fileHash' => $row['fileHash'],
            'uploadTime' => $row['uploadTime'],
            'downloads' => $row['downloads'],
            'downloadURL' => ($row['downloadURL'] ?? ''),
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
        if (!empty($row['coreFileID']) && isset($coreFiles[$row['coreFileID']])) {
            // since 6.1.0
            ['location' => $location, 'filename' => $filename] = $coreFiles[$row['coreFileID']];
            $additionalData['fileLocation'] = $location;
            $data['filename'] = $filename;
        } elseif (empty($row['downloadURL'])) {
            // before 6.1.0
            $additionalData['fileLocation'] = $this->getFilebaseDir() . 'files/' . \substr($row['fileHash'], 0, 2) . '/' . $row['versionID'] . '-' . $row['fileHash'];
        }

        ImportHandler::getInstance()
            ->getImporter('com.woltlab.filebase.file.version')
            ->import(
                $row['versionID'],
                $data,
                $additionalData
            );
    }

    /**
     * Counts filebase file comments.
     */
    public function countFilebaseFileComments()
    {
        return $this->countComments('com.woltlab.filebase.fileComment');
    }

    /**
     * Exports filebase file comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.filebase.fileComment',
            'com.woltlab.filebase.file.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebase file comment responses.
     */
    public function countFilebaseFileCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.filebase.fileComment');
    }

    /**
     * Exports filebase file comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.filebase.fileComment',
            'com.woltlab.filebase.file.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebase file likes.
     */
    public function countFilebaseFileLikes()
    {
        return $this->countLikes('com.woltlab.filebase.likeableFile');
    }

    /**
     * Exports filebase file likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileLikes($offset, $limit)
    {
        $this->exportLikes(
            'com.woltlab.filebase.likeableFile',
            'com.woltlab.filebase.file.like',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebase file version likes.
     */
    public function countFilebaseFileVersionLikes()
    {
        return $this->countLikes('com.woltlab.filebase.likeableFileVersion');
    }

    /**
     * Exports filebase file version likes.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileVersionLikes($offset, $limit)
    {
        $this->exportLikes(
            'com.woltlab.filebase.likeableFileVersion',
            'com.woltlab.filebase.file.version.like',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebae file attachments.
     */
    public function countFilebaseFileAttachments()
    {
        if ($this->hasFilebaseContentAttachments()) {
            return $this->countFilebaseContentAttachments(
                'com.woltlab.filebase.file.content',
                'com.woltlab.filebase.file'
            );
        }

        return $this->countAttachments('com.woltlab.filebase.file');
    }

    /**
     * Exports filebase file attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileAttachments($offset, $limit)
    {
        if ($this->hasFilebaseContentAttachments()) {
            $this->exportFilebaseContentAttachments(
                'com.woltlab.filebase.file.content',
                'com.woltlab.filebase.file',
                'com.woltlab.filebase.file.attachment',
                $offset,
                $limit
            );

            return;
        }

        $this->exportAttachments(
            'com.woltlab.filebase.file',
            'com.woltlab.filebase.file.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts filebae file version attachments.
     */
    public function countFilebaseFileVersionAttachments()
    {
        if ($this->hasFilebaseContentAttachments()) {
            return $this->countFilebaseContentAttachments(
                'com.woltlab.filebase.version.content',
                'com.woltlab.filebase.version'
            );
        }

        return $this->countAttachments('com.woltlab.filebase.version');
    }

    /**
     * Exports filebase file version attachments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportFilebaseFileVersionAttachments($offset, $limit)
    {
        if ($this->hasFilebaseContentAttachments()) {
            $this->exportFilebaseContentAttachments(
                'com.woltlab.filebase.version.content',
                'com.woltlab.filebase.version',
                'com.woltlab.filebase.file.version.attachment',
                $offset,
                $limit
            );

            return;
        }

        $this->exportAttachments(
            'com.woltlab.filebase.version',
            'com.woltlab.filebase.file.version.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Returns `true` if the attachments of the imported Filebase belong to the
     * file and version contents.
     *
     * @since 6.3
     */
    private function hasFilebaseContentAttachments(): bool
    {
        return Package::compareVersion($this->getPackageVersion('com.woltlab.filebase'), '6.3.0 Alpha 1', '>=');
    }

    /**
     * Counts the Filebase attachments that belong to a content and those that
     * still belong to the file or version, because the attachment migration of
     * Filebase 6.3 has not run in the imported system yet.
     *
     * @since 6.3
     */
    private function countFilebaseContentAttachments(string $contentObjectType, string $legacyObjectType): int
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
     * Exports the Filebase attachments counted by `countFilebaseContentAttachments()`.
     * An attachment of a content is exported with the id of its file or version
     * and the language code of the content.
     *
     * @param 'com.woltlab.filebase.file.content'|'com.woltlab.filebase.version.content' $contentObjectType
     * @since 6.3
     */
    private function exportFilebaseContentAttachments(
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
        $contents = $this->getFilebaseContents($contentObjectType, $contentIDs);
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
                'userID' => $attachment['userID'] ?: null,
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
     * Returns the id of the file or version and the language code of each
     * content, an empty string denotes a content without a language.
     *
     * @param 'com.woltlab.filebase.file.content'|'com.woltlab.filebase.version.content' $contentObjectType
     * @param list<int> $contentIDs
     * @return array<int, array{objectID: int, languageCode: string}>
     * @since 6.3
     */
    private function getFilebaseContents(string $contentObjectType, array $contentIDs): array
    {
        if ($contentIDs === []) {
            return [];
        }

        [$tableName, $contentIndexName, $objectIndexName] = match ($contentObjectType) {
            'com.woltlab.filebase.file.content' => ['file_content', 'fileContentID', 'fileID'],
            'com.woltlab.filebase.version.content' => ['file_version_content', 'versionContentID', 'versionID'],
        };

        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add("content.{$contentIndexName} IN (?)", [$contentIDs]);

        $sql = "SELECT      content.{$contentIndexName} AS contentID, content.{$objectIndexName} AS objectID,
                            language.languageCode
                FROM        filebase" . $this->dbNo . "_{$tableName} content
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

    /**
     * Counts pages.
     */
    public function countPages()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_page
                WHERE   pageType IN (?, ?, ?)
                    AND originIsSystem = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute(['text', 'html', 'tpl', 0]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports pages.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportPages($offset, $limit)
    {
        // get page ids
        $pageIDs = [];
        $sql = "SELECT      pageID
                FROM        wcf" . $this->dbNo . "_page
                WHERE       pageType IN (?, ?, ?)
                        AND originIsSystem = ?
                ORDER BY    pageID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute(['text', 'html', 'tpl', 0]);
        while ($pageID = $statement->fetchColumn()) {
            $pageIDs[] = $pageID;
        }
        if (empty($pageIDs)) {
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
            $contents[$row['pageID']][$row['languageCode'] ?: 0] = [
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
                'cssClassName' => ($row['cssClassName'] ?? ''),
                'availableDuringOfflineMode' => ($row['availableDuringOfflineMode'] ?? 0),
                'allowSpidersToIndex' => ($row['allowSpidersToIndex'] ?? 1),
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

    /**
     * Retruns the number of article categories.
     *
     * @return  int
     */
    public function countMediaCategories()
    {
        return $this->countCategories('com.woltlab.wcf.media.category');
    }

    /**
     * Exports media categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportMediaCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.wcf.media.category',
            'com.woltlab.wcf.media.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts media.
     */
    public function countMedia()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_media";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports media.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportMedia($offset, $limit)
    {
        // get media ids
        $mediaIDs = [];
        $sql = "SELECT      mediaID
                FROM        wcf" . $this->dbNo . "_media
                ORDER BY    mediaID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($mediaID = $statement->fetchColumn()) {
            $mediaIDs[] = $mediaID;
        }
        if (empty($mediaIDs)) {
            return;
        }

        // get media contents
        $contents = [];
        // Since 6.3, the contents are stored in the `*_l10n` table.
        $contentTable = Package::compareVersion($this->getPackageVersion('com.woltlab.wcf'), '6.3.0 Alpha 1', '>=')
            ? 'media_l10n'
            : 'media_content';
        $conditionBuilder = new PreparedStatementConditionBuilder();
        $conditionBuilder->add('media_content.mediaID IN (?)', [$mediaIDs]);
        $sql = "SELECT  media_content.*,
                        (
                            SELECT  languageCode
                            FROM    wcf" . $this->dbNo . "_language
                            WHERE   languageID = media_content.languageID
                        ) AS languageCode
                FROM    wcf" . $this->dbNo . "_{$contentTable} media_content
                " . $conditionBuilder;
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditionBuilder->getParameters());
        while ($row = $statement->fetchArray()) {
            if (!isset($contents[$row['mediaID']])) {
                $contents[$row['mediaID']] = [];
            }
            $contents[$row['mediaID']][$row['languageCode'] ?: 0] = [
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

        // Since 6.3, the files are stored using the upload API. Media that has
        // not been migrated yet has no `fileID` and uses the legacy storage.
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
                'categoryID' => (!empty($row['categoryID']) ? $row['categoryID'] : null),
                'filename' => $filename,
                'uploadTime' => $row['uploadTime'],
                'userID' => $row['userID'],
                'username' => $row['username'],
                'captionEnableHtml' => $row['captionEnableHtml'] ?? 0,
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

    /**
     * Counts article categories.
     */
    public function countArticleCategories()
    {
        return $this->countCategories('com.woltlab.wcf.article.category');
    }

    /**
     * Exports article categories.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportArticleCategories($offset, $limit)
    {
        $this->exportCategories(
            'com.woltlab.wcf.article.category',
            'com.woltlab.wcf.article.category',
            $offset,
            $limit
        );
    }

    /**
     * Counts articles.
     */
    public function countArticles()
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_article";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute();
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports articles.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportArticles($offset, $limit)
    {
        // get article ids
        $articleIDs = [];
        $sql = "SELECT      articleID
                FROM        wcf" . $this->dbNo . "_article
                ORDER BY    articleID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute();
        while ($articleID = $statement->fetchColumn()) {
            $articleIDs[] = $articleID;
        }
        if (empty($articleIDs)) {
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
            $contents[$row['articleID']][$row['languageCode'] ?: 0] = [
                'title' => $row['title'],
                'teaser' => $row['teaser'],
                'content' => $row['content'],
                'imageID' => $row['imageID'],
                'teaserImageID' => ($row['teaserImageID'] ?? null),
                'hasEmbeddedObjects' => $row['hasEmbeddedObjects'],
                'metaTitle' => $row['metaTitle'] ?? '',
                'metaDescription' => $row['metaDescription'] ?? '',
            ];

            $contentIDs[$row['languageCode'] ?: 0] = $row['articleContentID'];
        }

        $tags = $this->getTags('com.woltlab.wcf.article', \array_values($contentIDs));
        foreach ($contents as $articleID => $data) {
            foreach ($data as $languageCode => $articleContent) {
                $contentID = $contentIDs[$languageCode];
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
                'isDeleted' => ($row['isDeleted'] ?? 0),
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

    /**
     * Counts article attachments.
     *
     * @since 6.2
     */
    public function countArticleAttachments(): int
    {
        return $this->countAttachments('com.woltlab.wcf.article');
    }

    /**
     * Exports article attachments.
     *
     * @since 6.2
     */
    public function exportArticleAttachments(int $offset, int $limit): void
    {
        $this->exportAttachments(
            'com.woltlab.wcf.article',
            'com.woltlab.wcf.article.attachment',
            $offset,
            $limit
        );
    }

    /**
     * Counts article comments.
     */
    public function countArticleComments()
    {
        return $this->countComments('com.woltlab.wcf.articleComment');
    }

    /**
     * Exports article comments.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportArticleComments($offset, $limit)
    {
        $this->exportComments(
            'com.woltlab.wcf.articleComment',
            'com.woltlab.wcf.article.comment',
            $offset,
            $limit
        );
    }

    /**
     * Counts article comment responses.
     */
    public function countArticleCommentResponses()
    {
        return $this->countCommentResponses('com.woltlab.wcf.articleComment');
    }

    /**
     * Exports article comment responses.
     *
     * @param   integer     $offset
     * @param   integer     $limit
     */
    public function exportArticleCommentResponses($offset, $limit)
    {
        $this->exportCommentResponses(
            'com.woltlab.wcf.articleComment',
            'com.woltlab.wcf.article.comment.response',
            $offset,
            $limit
        );
    }

    /**
     * Counts comments.
     *
     * @param   integer     $objectType
     * @return      integer
     */
    private function countComments($objectType)
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_comment
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.comment.commentableContent', $objectType),
        ]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports comments.
     *
     * @param   string      $objectType
     * @param   string      $importer
     * @param   integer     $offset
     * @param   integer     $limit
     */
    private function exportComments($objectType, $importer, $offset, $limit)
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
                'enableHtml' => (isset($row['enableHtml'])) ? $row['enableHtml'] : 0,
                'isDisabled' => (isset($row['isDisabled'])) ? $row['isDisabled'] : 0,
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import($row['commentID'], $data);
        }
    }

    /**
     * Counts comment responses.
     *
     * @param   string      $objectType
     * @return      integer
     */
    private function countCommentResponses($objectType)
    {
        $sql = "SELECT  COUNT(*) AS count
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
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports profile Comment responses.
     *
     * @param   string      $objectType
     * @param   string      $importer
     * @param   integer     $offset
     * @param   integer     $limit
     */
    private function exportCommentResponses($objectType, $importer, $offset, $limit)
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
                'enableHtml' => (isset($row['enableHtml'])) ? $row['enableHtml'] : 0,
                'isDisabled' => (isset($row['isDisabled'])) ? $row['isDisabled'] : 0,
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import($row['responseID'], $data);
        }
    }

    /**
     * Counts likes.
     *
     * @param   string      $objectType
     * @return      integer
     */
    private function countLikes($objectType)
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_like
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.like.likeableObject', $objectType),
        ]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports likes.
     *
     * @param   string      $objectType
     * @param   string      $importer
     * @param   integer     $offset
     * @param   integer     $limit
     */
    private function exportLikes($objectType, $importer, $offset, $limit)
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

    /**
     * Returns the number of attachments.
     *
     * @param   string      $objectType
     * @return  integer
     */
    private function countAttachments($objectType)
    {
        $sql = "SELECT  COUNT(*) AS count
                FROM    wcf" . $this->dbNo . "_attachment
                WHERE   objectTypeID = ?
                    AND objectID IS NOT NULL";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $objectType),
        ]);
        $row = $statement->fetchArray();

        return $row['count'];
    }

    /**
     * Exports attachments.
     *
     * @param   string      $objectType
     * @param   string      $importer
     * @param   integer     $offset
     * @param   integer     $limit
     */
    private function exportAttachments($objectType, $importer, $offset, $limit)
    {
        if (\version_compare($this->getPackageVersion('com.woltlab.wcf'), '6.1.0 Alpha 1', '>=')) {
            $this->exportAttachmentsFromFiles($objectType, $importer, $offset, $limit);

            return;
        }

        $sql = "SELECT      *
                FROM        wcf" . $this->dbNo . "_attachment
                WHERE       objectTypeID = ?
                        AND objectID IS NOT NULL
                ORDER BY    attachmentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([$this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $objectType)]);
        while ($row = $statement->fetchArray()) {
            $fileLocation = $this->fileSystemPath . 'attachments/' . \substr($row['fileHash'], 0, 2) . '/' . $row['attachmentID'] . '-' . $row['fileHash'];

            // WoltLab Suite 5.2 uses the `.bin` extension for attachments.
            if (!\is_readable($fileLocation) && \is_readable("{$fileLocation}.bin")) {
                $fileLocation .= '.bin';
            }

            $data = [
                'objectID' => $row['objectID'],
                'userID' => $row['userID'] ?: null,
                'filename' => $row['filename'],
                'downloads' => $row['downloads'],
                'lastDownloadTime' => $row['lastDownloadTime'],
                'uploadTime' => $row['uploadTime'],
                'showOrder' => $row['showOrder'],
            ];

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(
                    $row['attachmentID'],
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    /**
     * Exports the attachments stored using the upload pipeline starting with
     * WoltLab Suite 6.1.
     *
     * @since 6.2
     */
    private function exportAttachmentsFromFiles(string $objectType, string $importer, int $offset, int $limit): void
    {
        $sql = "SELECT      attachmentID, objectID, userID, downloads, lastDownloadTime, uploadTime, showOrder, fileID
                FROM        wcf" . $this->dbNo . "_attachment
                WHERE       objectTypeID = ?
                        AND objectID IS NOT NULL
                        AND fileID IS NOT NULL
                ORDER BY    attachmentID";
        $statement = $this->database->prepareUnmanaged($sql, $limit, $offset);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.attachment.objectType', $objectType)
        ]);
        $attachments = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $fileIDs = \array_map(static fn(array $row) => $row['fileID'], $attachments);
        if ($fileIDs === []) {
            return;
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add("fileID IN (?)", [$fileIDs]);

        $sql = "SELECT  fileID, filename, fileHash, fileExtension
                FROM    wcf" . $this->dbNo . "_file
                {$conditions}";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute($conditions->getParameters());
        $files = [];
        while ($row = $statement->fetchArray()) {
            $files[$row['fileID']] = $row;
        }

        foreach ($attachments as $attachment) {
            $file = $files[$attachment['fileID']] ?? null;
            if ($file === null) {
                continue;
            }

            $data = [
                'objectID' => $attachment['objectID'],
                'userID' => $attachment['userID'] ?: null,
                'filename' => $file['filename'],
                'downloads' => $attachment['downloads'],
                'lastDownloadTime' => $attachment['lastDownloadTime'],
                'uploadTime' => $attachment['uploadTime'],
                'showOrder' => $attachment['showOrder'],
            ];

            $sourceFilename = \sprintf(
                '%d-%s.%s',
                $file['fileID'],
                $file['fileHash'],
                $file['fileExtension'],
            );
            $folderA = \substr($file['fileHash'], 0, 2);
            $folderB = \substr($file['fileHash'], 2, 2);

            $relativePath = \sprintf(
                '_data/%s/files/%s/%s/',
                $file['fileExtension'] !== 'bin' ? 'public' : 'private',
                $folderA,
                $folderB,
            );

            $fileLocation = $this->fileSystemPath . $relativePath . $sourceFilename;

            ImportHandler::getInstance()
                ->getImporter($importer)
                ->import(
                    $attachment['attachmentID'],
                    $data,
                    ['fileLocation' => $fileLocation]
                );
        }
    }

    /**
     * Returns all existing WCF 2.0 user options.
     *
     * @return  array
     */
    private function getExistingUserOptions()
    {
        $optionsNames = [];
        $sql = "SELECT  optionName
                FROM    wcf1_user_option
                WHERE   optionName NOT LIKE ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute(['option%']);
        while ($row = $statement->fetchArray()) {
            $optionsNames[] = $row['optionName'];
        }

        return $optionsNames;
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
     * Returns the version of a package in the imported system or `false` if the package is
     * not installed in the imported system.
     *
     * @param   string      $name
     * @return  string|boolean
     */
    private function getPackageVersion($name)
    {
        $sql = "SELECT  packageVersion
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute([$name]);
        $row = $statement->fetchArray();
        if ($row !== false) {
            return $row['packageVersion'];
        }

        return false;
    }

    /**
     * Returns tags to import.
     *
     * @param   string      $objectType
     * @param   integer[]   $objectIDs
     * @return  string[][]
     */
    private function getTags($objectType, array $objectIDs)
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
     * Returns the ids of labels to import.
     *
     * @param   string      $objectType
     * @param   integer[]   $objectIDs
     * @return  integer[][]
     */
    private function getLabels($objectType, array $objectIDs)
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
     * Returns the id of an object type in the imported system or null if no such
     * object type exists.
     *
     * @param   string      $definitionName
     * @param   string      $objectTypeName
     * @return  integer|null
     */
    private function getObjectTypeID($definitionName, $objectTypeName)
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
        $row = $statement->fetchArray();
        if ($row !== false) {
            return $row['objectTypeID'];
        }

        return null;
    }

    /**
     * Returns the number of categories.
     *
     * @param   string      $objectType
     * @return  integer
     */
    private function countCategories($objectType)
    {
        $sql = "SELECT  COUNT(*)
                FROM    wcf" . $this->dbNo . "_category
                WHERE   objectTypeID = ?";
        $statement = $this->database->prepareUnmanaged($sql);
        $statement->execute([
            $this->getObjectTypeID('com.woltlab.wcf.category', $objectType),
        ]);

        return $statement->fetchColumn();
    }

    /**
     * Exports categories.
     *
     * @param   string      $objectType
     * @param   string      $importer
     * @param   integer     $offset
     * @param   integer     $limit
     */
    private function exportCategories($objectType, $importer, $offset, $limit)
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
     * Reads i18n values from the source database and filters by known language ids.
     *
     * @param       string[]        $i18nValues     list of items
     * @return      string[][][]    list of values by language item and language id
     */
    private function getI18nValues(array $i18nValues)
    {
        if (empty($i18nValues)) {
            return [];
        }

        $conditions = new PreparedStatementConditionBuilder();
        $conditions->add("language_item.languageItem IN (?)", [$i18nValues]);

        $sql = "SELECT      language_item.languageItem, language_item.languageItemValue, language.languageCode
                FROM        wcf" . $this->dbNo . "_language_item language_item
                LEFT JOIN   wcf" . $this->dbNo . "_language language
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

            $languageItem = $row['languageItem'];
            if (!isset($i18nValues[$languageItem])) {
                $i18nValues[$languageItem] = [];
            }
            $i18nValues[$languageItem][$language->languageID] = $row['languageItemValue'];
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
     * Returns the installation directory of the filebase.
     *
     * @return  string
     */
    private function getFilebaseDir()
    {
        $sql = "SELECT  packageDir
                FROM    wcf" . $this->dbNo . "_package
                WHERE   package = ?";
        $statement = $this->database->prepareUnmanaged($sql, 1);
        $statement->execute(['com.woltlab.filebase']);
        $row = $statement->fetchArray();
        if ($row !== false) {
            return FileUtil::getRealPath($this->fileSystemPath . $row['packageDir']);
        }

        return '';
    }

    /**
     * Returns a map that maps the id to the location of the file.
     *
     * @param int[] $fileIDs
     *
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
