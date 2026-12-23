<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

/**
 * Test Page Component GUI
 * @author            Roberto Pasini <bonjour@kalamun.net>
 * @ilCtrl_isCalledBy ilCataloguePluginGUI: ilPCPluggedGUI
 * @ilCtrl_isCalledBy ilCataloguePluginGUI: ilUIPluginRouterGUI
 */
class ilCataloguePluginGUI extends ilPageComponentPluginGUI
{
    // number of course selectors in the form (properties course_id_0 to course_id_4)
    protected const COURSE_SLOTS = 5;

    protected ilLanguage $lng;
    protected ilCtrl $ctrl;
    protected ilGlobalTemplateInterface $tpl;
    protected ilTree $tree;
    protected ilObjUser $user;
    protected ilDBInterface $db;

    public function __construct()
    {
        global $DIC;

        parent::__construct();

        $this->lng = $DIC->language();
        $this->ctrl = $DIC->ctrl();
        $this->tpl = $DIC['tpl'];
        $this->tree = $DIC->repositoryTree();
        $this->user = $DIC->user();
        $this->db = $DIC->database();
    }

    /**
     * Execute command
     */
    public function executeCommand(): void
    {
        $next_class = $this->ctrl->getNextClass();

        switch ($next_class) {
            default:
                // perform valid commands
                $cmd = $this->ctrl->getCmd();
                if (in_array($cmd, array("create", "create_plug", "save", "edit", "update", "cancel"))) {
                    // writing commands: POST form submission only, whose CSRF token has been checked by ilCtrl
                    if (in_array($cmd, array("create", "create_plug", "save", "update")) && !$this->isTokenCheckedPost()) {
                        $cmd = in_array($cmd, array("create", "create_plug")) ? "insert" : "edit";
                    }
                    $this->$cmd();
                }
                break;
        }
    }

    /**
     * True for a POST sent to an ilCtrl form action (getFormAction(): cmd=post + rtoken).
     * ilCtrl only returns a command for cmd=post once the rtoken has been verified,
     * so a GET link or a POST without "cmd=post" never reaches a writing command.
     */
    protected function isTokenCheckedPost(): bool
    {
        global $DIC;
        $request = $DIC->http()->request();
        $query = $request->getQueryParams();

        return $request->getMethod() === 'POST' && ($query['cmd'] ?? '') === 'post';
    }

    /**
     * Create
     */
    public function insert(): void
    {
        $form = $this->initForm(true);
        $this->tpl->setContent($form->getHTML());
    }

    /**
     * Save new pc example element
     */
    public function create(): void
    {
        $form = $this->initForm(true);
        if ($this->saveForm($form, true)) {
            $this->tpl->setOnScreenMessage("success", $this->lng->txt("msg_obj_modified"), true);
            $this->returnToParent();
        }
        $form->setValuesByPost();
        $this->tpl->setContent($form->getHTML());
    }

    public function edit(): void
    {
        $form = $this->initForm();

        $this->tpl->setContent($form->getHTML());
    }

    public function update(): void
    {
        $form = $this->initForm(false);
        if ($this->saveForm($form, false)) {
            $this->tpl->setOnScreenMessage("success", $this->lng->txt("msg_obj_modified"), true);
            $this->returnToParent();
        }
        $form->setValuesByPost();
        $this->tpl->setContent($form->getHTML());
    }

    /**
     * Assignable roles (global and local), local roles of deleted objects excluded
     * @return array<int, string> title by role obj_id
     */
    protected function getRoles(): array
    {
        global $DIC;
        $rbacreview = $DIC->rbac()->review();

        // ILIAS 11: getRolesByFilter() returns a generator
        $role_list = iterator_to_array($rbacreview->getRolesByFilter(ilRbacReview::FILTER_ALL, 0, ''), false);

        $parents = array_values(array_unique(array_filter(array_map(fn($role) => (int) $role['parent'], $role_list))));
        $this->tree->preloadDeleted($parents);

        $rows = [];
        foreach ($role_list as $role) {
            if (
                $role['parent'] and
                    (
                        $this->tree->isDeleted((int) $role['parent']) or
                        !$this->tree->isInTree((int) $role['parent'])
                    )
            ) {
                continue;
            }

            $rows[(int) $role['obj_id']] = ilObjRole::_getTranslation($role['title']);
        }
        asort($rows, SORT_NATURAL | SORT_FLAG_CASE);

        return $rows;
    }

    /**
     * Courses still in the repository, in one query (instead of one object instance per course)
     * @return array<int, string> title by course obj_id
     */
    public static function getCourses(): array
    {
        global $DIC;
        $db = $DIC->database();

        $query = "SELECT o.obj_id, o.title FROM object_data o WHERE o.type = 'crs' AND EXISTS ("
            . "SELECT 1 FROM object_reference r WHERE r.obj_id = o.obj_id AND r.deleted IS NULL) ORDER BY o.title";
        $res = $db->query($query);
        $courses = [];
        while ($row = $db->fetchAssoc($res)) {
            $courses[(int) $row['obj_id']] = (string) $row['title'];
        }

        return $courses;
    }

    /**
     * Init editing form
     */
    protected function initForm(bool $a_create = false): ilPropertyFormGUI
    {
        $form = new ilPropertyFormGUI();

        // title
        $input_title = new ilTextInputGUI($this->plugin->txt("title"), 'title');
        $input_title->setMaxLength(255);
        $input_title->setSize(40);
        $input_title->setRequired(false);
        $form->addItem($input_title);

        // description
        $input_description = new ilTextInputGUI($this->plugin->txt("description"), 'description');
        $input_description->setMaxLength(255);
        $input_description->setSize(40);
        $input_description->setRequired(false);
        $form->addItem($input_description);

        $available_courses = self::getCourses();
        $available_roles = $this->getRoles();

        // role
        $select_role_id = new ilSelectInputGUI($this->plugin->txt("role"), "role_id");
        $select_role_id->setOptions([""] + $available_roles);
        $select_role_id->setRequired(false);
        $form->addItem($select_role_id);

        // courses
        $select_course = [];
        for ($i = 0; $i < self::COURSE_SLOTS; $i++) {
            $select_course[$i] = new ilSelectInputGUI($this->plugin->txt("course") . ' ' . ($i + 1), "course_id_" . $i);
            $select_course[$i]->setOptions([""] + $available_courses);
            $select_course[$i]->setRequired(false);
            $form->addItem($select_course[$i]);
        }

        // save and cancel commands
        if ($a_create) {
            $this->addCreationButton($form);
            $form->addCommandButton("cancel", $this->lng->txt("cancel"));
            $form->setTitle($this->plugin->getPluginName());
        } else {
            $prop = $this->getProperties();

            $input_title->setValue($prop['title'] ?? "");
            $input_description->setValue($prop['description'] ?? "");
            $select_role_id->setValue($prop['role_id'] ?? "");

            for ($i = 0; $i < self::COURSE_SLOTS; $i++) {
                $select_course[$i]->setValue($prop['course_id_' . $i] ?? "");
            }

            $form->addCommandButton("update", $this->lng->txt("save"));
            $form->addCommandButton("cancel", $this->lng->txt("cancel"));
            $form->setTitle($this->plugin->getPluginName());
        }

        $form->setFormAction($this->ctrl->getFormAction($this));
        return $form;
    }

    protected function saveForm(ilPropertyFormGUI $form, bool $a_create): bool
    {
        if ($form->checkInput()) {
            $properties = $this->getProperties();

            $properties['title'] = $form->getInput('title');
            $properties['description'] = $form->getInput('description');
            $properties['role_id'] = (string) (int) $form->getInput('role_id');
            for ($i = 0; $i < self::COURSE_SLOTS; $i++) {
                $properties['course_id_' . $i] = (string) (int) $form->getInput('course_id_' . $i);
            }

            if ($a_create) {
                return $this->createElement($properties);
            } else {
                return $this->updateElement($properties);
            }
        }

        return false;
    }

    /**
     * Cancel
     */
    public function cancel()
    {
        $this->returnToParent();
    }

    protected static function esc($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Get HTML for element
     * @param string    page mode (edit, presentation, print, preview, offline)
     * @return string   html code
     */
    public function getElementHTML(string $a_mode, array $a_properties, string $a_plugin_version): string
    {
        global $DIC;

        // only for the users of the chosen role; always displayed for admins and in the page editor
        $user_roles = array_map('intval', $DIC->rbac()->review()->assignedRoles((int) $this->user->getId()));
        $role_id = (int) ($a_properties['role_id'] ?? 0);
        if ($a_mode !== 'edit' && !in_array(SYSTEM_ROLE_ID, $user_roles) && ($role_id === 0 || !in_array($role_id, $user_roles))) {
            return "";
        }

        // already escaped by the page XSL: no double encoding (as in Card)
        $title = htmlspecialchars((string) ($a_properties['title'] ?? ""), ENT_QUOTES, 'UTF-8', false);
        $description = htmlspecialchars((string) ($a_properties['description'] ?? ""), ENT_QUOTES, 'UTF-8', false);

        $courses = $this->getCatalogueCourses($a_properties);

        ob_start();
        ?>
        <div class="kalamun-catalogue">
            <div class="kalamun-catalogue_body">
                <div class="kalamun-catalogue_title">
                    <h2><?= $title; ?></h2>
                    <?php
                    if (!empty($description)) {?>
                        <div class="kalamun-catalogue_description"><?= $description; ?></div>
                    <?php }
                    ?>
                </div>
                <div class="kalamun-catalogue_courses">
                    <?php
                    foreach ($courses as $course) {
                        $course_title = static::esc($course['title']);
                        $course_description = static::esc($course['description']);
                        $permalink = static::esc($course['permalink']);
                        $tile_image_path = static::esc($course['tile_image']);
                        $typical_learning_time = $course['typical_learning_time'];
                        ?>
                        <div class="kalamun-catalogue_course" data-permalink="<?= $permalink; ?>">
                            <div class="kalamun-catalogue_thumb">
                                <?= ($tile_image_path !== '' ? '<a href="' . $permalink . '" title="' . $course_title . '"><img src="' . $tile_image_path . '" alt=""></a>' : '<span class="empty-thumb"></span>'); ?>
                            </div>
                            <div class="kalamun-catalogue_course_body">
                                <div class="kalamun-catalogue_heading">
                                    <h3><?= $course_title; ?></h3>
                                </div>
                                <div class="kalamun-catalogue_course_meta">
                                    <p class="kalamun-catalogue_title"><?= $course_title; ?></p>
                                    <?php
                                    if (!empty($course_description)) {
                                        ?><p><?= $course_description; ?></p><?php
                                    }
                                    ?>
                                    <div class="kalamun-catalogue_course_progress">
                                        <?php
                                        if (!empty($typical_learning_time)) {
                                            ?>
                                            <div class="kalamun-catalogue_course_progress_line learning-time">
                                                <?php
                                                $time = [
                                                    "h" => floor($typical_learning_time / 3600),
                                                    "m" => floor($typical_learning_time / 60) % 60,
                                                ];
                                                echo '<h6>' . $this->plugin->txt('course_estimated_learning_time') . '</h6>';
                                                echo '<span><span class="icon-picto_timer"></span></span>';
                                                echo '<div>';
                                                    if ($time["h"] > 0) echo $time["h"] . ' ' . $this->plugin->txt('hours') . '<br>';
                                                    if ($time["m"] > 0) echo $time["m"] . ' ' . $this->plugin->txt('minutes');
                                                echo '</div>';
                                                ?>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                    <div class="kalamun-catalogue_course_cta">
                                        <a href="<?= $permalink; ?>"><button type="button"><?= $this->plugin->txt($course['spent_seconds'] > 60 ? 'continue' : 'start'); ?> <span class="icon-right"></span></button></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * The chosen courses that are online and visible to the user, in the order of the form,
     * with a few grouped queries for all of them.
     * @return array<int, array{title: string, description: string, permalink: string, tile_image: string, typical_learning_time: int, spent_seconds: int}>
     */
    protected function getCatalogueCourses(array $a_properties): array
    {
        global $DIC;
        $db = $this->db;
        $access = $DIC->access();
        $uid = (int) $this->user->getId();

        $obj_ids = [];
        for ($i = 0; $i < self::COURSE_SLOTS; $i++) {
            $obj_id = (int) ($a_properties['course_id_' . $i] ?? 0);
            if ($obj_id > 0 && !in_array($obj_id, $obj_ids, true)) {
                $obj_ids[] = $obj_id;
            }
        }
        if (!$obj_ids) {
            return [];
        }

        // object data and last reference of the online courses (as array_pop(ilObject::_getAllReferences()))
        $rows = [];
        $res = $db->query(
            "SELECT o.obj_id, o.title, o.description, MAX(r.ref_id) ref_id FROM object_data o"
            . " JOIN object_reference r ON r.obj_id = o.obj_id"
            . " WHERE o.type = 'crs' AND o.offline = 0 AND r.deleted IS NULL AND " . $db->in('o.obj_id', $obj_ids, false, 'integer')
            . " GROUP BY o.obj_id, o.title, o.description"
        );
        while ($row = $db->fetchAssoc($res)) {
            $rows[(int) $row['obj_id']] = $row;
        }
        if (!$rows) {
            return [];
        }

        $ref_ids = array_map(fn($row) => (int) $row['ref_id'], $rows);
        try {
            $DIC->repositoryTree()->preloadDeleted($ref_ids);
            $DIC->repositoryTree()->preloadDepthParent($ref_ids);
            $DIC['ilObjDataCache']->preloadReferenceCache($ref_ids);
            $DIC->rbac()->system()->preloadRbacPaCache($ref_ids, $uid);
            ilObjectActivation::preloadData($ref_ids);
            ilConditionHandler::preloadPersistedConditionsForTargetRecords('crs', array_keys($rows));        } catch (\Throwable $e) {
            // only an optimisation: the access checks work without it
            error_log('[Catalogue] preload failed: ' . $e->getMessage());
        }

        // time spent by the user in each course (as ilLearningProgress::_getProgress()), in one query
        $spent = [];
        $res = $db->query(
            "SELECT obj_id, SUM(spent_seconds) spent FROM read_event WHERE usr_id = " . $db->quote($uid, 'integer')
            . " AND " . $db->in('obj_id', array_keys($rows), false, 'integer') . " GROUP BY obj_id"
        );
        while ($row = $db->fetchAssoc($res)) {
            $spent[(int) $row['obj_id']] = (int) $row['spent'];
        }

        $has_tabs = class_exists('dciSkin_tabs');
        $courses = [];
        foreach ($obj_ids as $obj_id) {
            if (!isset($rows[$obj_id])) {
                continue;
            }
            $ref_id = (int) $rows[$obj_id]['ref_id'];
            if (!$access->checkAccess('visible', '', $ref_id)) {
                continue;
            }

            $this->ctrl->setParameterByClass("ilrepositorygui", "ref_id", $ref_id);
            $permalink = $this->ctrl->getLinkTargetByClass("ilrepositorygui", "view");

            // first page of the DCI course menu not completed yet (empty when the user cannot read the course)
            if ($has_tabs) {
                foreach (dciSkin_tabs::getCourseTabs($ref_id) as $page) {
                    if (empty($page['completed']) && !empty($page['permalink'])) {
                        $permalink = $page['permalink'];
                        break;
                    }
                }
            }

            $obj_properties = \ILIAS\ILIASObject\LocalDIC::dic()['properties.aggregator']->getFor($obj_id, 'crs');

            $courses[] = [
                'title' => (string) $rows[$obj_id]['title'],
                'description' => (string) $rows[$obj_id]['description'],
                'permalink' => $permalink,
                'tile_image' => $obj_properties->getPropertyTileImage()->getTileImage(),
                // ILIAS 11: ilMDEducational was removed, read the LOM typical learning time through the Metadata service
                'typical_learning_time' => ilLPStatus::_getTypicalLearningTime('crs', $obj_id),
                'spent_seconds' => $spent[$obj_id] ?? 0,
            ];
        }
        $this->ctrl->clearParameterByClass("ilrepositorygui", "ref_id");

        // the tile image resources of all the courses in one go, instead of one lookup per image
        $rids = array_values(array_filter(array_map(fn($course) => (string) $course['tile_image']?->getRid(), $courses)));
        if ($rids) {
            try {
                $DIC->resourceStorage()->preload($rids);
            } catch (\Throwable $e) {
                // only an optimisation
                error_log('[Catalogue] resource preload failed: ' . $e->getMessage());
            }
        }
        foreach ($courses as $i => $course) {
            $courses[$i]['tile_image'] = $this->getHighResTileImageUrl($course['tile_image']);
        }

        return $courses;
    }

    /**
     * getSrcUrlForLegacyForm() always returns the smallest generated flavour
     * (xs, 120px), so fetch the flavour URLs directly and take a larger one
     */
    private function getHighResTileImageUrl(
        ?\ILIAS\ILIASObject\Properties\CoreProperties\TileImage\TileImage $tile_image
    ): string {
        if ($tile_image === null) {
            return '';
        }

        $rid = $tile_image->getRid();
        if (!empty($rid)) {
            global $DIC;
            $resource_storage = $DIC->resourceStorage();
            $resource = $resource_storage->manage()->find($rid);
            if ($resource !== null) {
                $flavour_definition = new \ILIAS\ILIASObject\Properties\CoreProperties\TileImage\FlavourDefinition();
                $flavour = $resource_storage->flavours()->get($resource, $flavour_definition);
                $urls = $resource_storage->consume()->flavourUrls($flavour)->getURLsAsArray(false);
                // 0 = 1920px, 1 = 960px, 2 = 480px ...
                if (!empty($urls[1])) {
                    return $urls[1];
                }
            }
            return $tile_image->getSrcUrlForLegacyForm();
        }

        return '';
    }
}
