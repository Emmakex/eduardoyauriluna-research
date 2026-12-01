<?php
/** Structured EN/ES pairing UI for Research records. */
declare(strict_types=1);

if (! defined('ABSPATH')) { exit; }

final class Eduardo_Research_Manager_Translation_Admin {
    private const PREVIEW_PREFIX = 'eduardo_research_manager_translation_preview_';
    private const EDIT_PREFIX = 'eduardo_research_manager_translation_edit_';
    private const NOTICE_PREFIX = 'eduardo_research_manager_translation_notice_';

    public function register(): void {
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_post_eduardo_research_manager_preview_translation', array($this, 'handle_preview'));
        add_action('admin_post_eduardo_research_manager_apply_translation_preview', array($this, 'handle_apply'));
        add_action('admin_post_eduardo_research_manager_rollback_translation_edit', array($this, 'handle_rollback'));
    }

    public function menu(): void {
        add_management_page(
            'Research Translations',
            'Research Translations',
            'manage_options',
            'eduardo-research-translations',
            array($this, 'render')
        );
    }

    public function render(): void {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access Research Translations.', 'eduardo-research-manager'));
        }

        $editor = Eduardo_Research_Manager::translation_editor();
        $types = $editor->supported_types();
        $post_type = isset($_GET['erm_translation_type']) ? sanitize_key((string) wp_unslash($_GET['erm_translation_type'])) : 'research_line';
        if (! isset($types[$post_type])) { $post_type = 'research_line'; }
        $en = $editor->list_candidates($post_type, 'en');
        $es = $editor->list_candidates($post_type, 'es');
        $prepared = get_transient($this->preview_key());
        $prepared = is_array($prepared) ? $prepared : array();
        $last_edit = get_transient($this->edit_key());
        $last_edit = is_array($last_edit) ? $last_edit : array();
        $notice = $this->pull_notice();
        ?>
        <div class="wrap erm-translation-workspace" id="erm-translation-workspace">
          <style>
            .erm-translation-workspace { max-width:1440px; }
            .erm-translation-workspace *, .erm-translation-workspace *::before, .erm-translation-workspace *::after { box-sizing:border-box; }
            .erm-translation-workspace .erm-translation-panel { min-width:0; margin:16px 0; padding:20px; background:#fff; border:1px solid #c3c4c7; border-radius:6px; }
            .erm-translation-workspace .erm-translation-panel > h2 { margin-top:0; }
            .erm-translation-workspace .erm-translation-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:16px; }
            .erm-translation-workspace .erm-translation-field { min-width:0; overflow-wrap:anywhere; }
            .erm-translation-workspace .erm-translation-field label { display:block; font-weight:600; margin-bottom:5px; }
            .erm-translation-workspace .erm-translation-field select, .erm-translation-workspace input[type=text] { width:100%; min-width:0; max-width:100%; }
            .erm-translation-workspace .erm-translation-nav { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr)); gap:8px; margin:16px 0; }
            .erm-translation-workspace .erm-translation-nav a { display:block; min-height:40px; padding:10px 12px; border:1px solid #8c8f94; border-radius:4px; background:#fff; color:#135e96; text-decoration:none; overflow-wrap:anywhere; }
            .erm-translation-workspace .erm-translation-nav a[aria-current="page"] { color:#fff; background:#135e96; border-color:#135e96; font-weight:600; }
            .erm-translation-workspace .erm-translation-scroll { overflow-x:auto; max-width:100%; }
            .erm-translation-workspace .erm-translation-scroll table { min-width:680px; }
            .erm-translation-workspace td, .erm-translation-workspace th, .erm-translation-workspace code { overflow-wrap:anywhere; white-space:normal; }
            .erm-translation-workspace summary { cursor:pointer; padding:10px 0; font-weight:600; }
            .erm-translation-workspace .button { min-height:36px; white-space:normal; line-height:1.5; padding-top:6px; padding-bottom:6px; }
            .erm-translation-workspace :is(a,summary,input,select,button,.erm-translation-scroll):focus-visible { outline:3px solid #2271b1; outline-offset:3px; }
            .erm-translation-workspace fieldset { min-width:0; }
            @media (max-width:782px) { .erm-translation-workspace .erm-translation-panel { padding:14px; } .erm-translation-workspace .erm-translation-grid { grid-template-columns:1fr; } }
          </style>
          <h1><?php echo esc_html__('Research Translations', 'eduardo-research-manager'); ?></h1>
          <p><?php echo esc_html__('Pair existing English and Spanish Research records so the Theme can emit deterministic alternate-language navigation, hreflang and related academic metadata.', 'eduardo-research-manager'); ?></p>

          <?php if ($notice) : ?><div class="notice notice-<?php echo esc_attr((string) $notice['type']); ?> is-dismissible"><p><?php echo esc_html((string) $notice['message']); ?></p></div><?php endif; ?>

          <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=eduardo-research-workspace')); ?>"><?php echo esc_html__('Back to Research Dashboard', 'eduardo-research-manager'); ?></a></p>
          <?php if ($prepared) : ?>
            <section class="erm-translation-panel">
            <h2><?php echo esc_html__('Prepared Translation change', 'eduardo-research-manager'); ?></h2>
            <?php $actions = is_array($prepared['plan']['actions'] ?? null) ? count($prepared['plan']['actions']) : 0; ?>
            <table class="widefat striped" style="max-width:900px"><tbody>
              <tr><th scope="row">Operation</th><td><?php echo esc_html(strtoupper((string) ($prepared['operation'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Status</th><td><?php echo esc_html(strtoupper((string) ($prepared['status'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Risk</th><td><?php echo esc_html(strtoupper((string) ($prepared['risk'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Mutation actions</th><td><?php echo esc_html((string) $actions); ?></td></tr>
              <tr><th scope="row">Apply gate</th><td><?php echo ! empty($prepared['apply_allowed']) ? esc_html__('Allowed', 'eduardo-research-manager') : esc_html__('Blocked', 'eduardo-research-manager'); ?></td></tr>
              <?php if (empty($prepared['apply_allowed']) && '' !== (string) ($prepared['apply_blocker'] ?? '')) : ?><tr><th scope="row">Blocker</th><td><?php echo esc_html((string) $prepared['apply_blocker']); ?></td></tr><?php endif; ?>
              <tr><th scope="row">Plan ID</th><td><code><?php echo esc_html((string) ($prepared['plan_id'] ?? '')); ?></code></td></tr>
            </tbody></table>
            <?php if ('already-matching' === (string) ($prepared['status'] ?? '')) : ?>
              <p><strong><?php echo esc_html__('No mutation required: these records are already paired with the prepared evidence state.', 'eduardo-research-manager'); ?></strong></p>
            <?php elseif (! empty($prepared['apply_allowed'])) : ?>
              <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:12px"><input type="hidden" name="action" value="eduardo_research_manager_apply_translation_preview"><?php $this->render_nonce('erm_translation_apply'); ?><?php submit_button(__('Apply prepared Translation change', 'eduardo-research-manager'), 'primary', 'erm-translation-apply-submit', false); ?></form>
            <?php else : ?>
              <p><strong><?php echo esc_html__('Apply is blocked. Structured Research pair changes require explicit evidence confirmation and a source/reference.', 'eduardo-research-manager'); ?></strong></p>
            <?php endif; ?>
            </section>
          <?php endif; ?>

          <?php if ($last_edit && ! empty($last_edit['snapshot_id'])) : ?>
            <section class="erm-translation-panel">
            <h2><?php echo esc_html__('Latest reversible Translation edit', 'eduardo-research-manager'); ?></h2>
            <p><strong><?php echo esc_html(strtoupper((string) ($last_edit['operation'] ?? ''))); ?></strong> — <?php echo esc_html((string) ($last_edit['applied_at'] ?? '')); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="eduardo_research_manager_rollback_translation_edit"><?php $this->render_nonce('erm_translation_rollback'); ?><?php submit_button(__('Rollback latest Translation edit', 'eduardo-research-manager'), 'secondary', 'erm-translation-rollback-submit', false); ?></form>
            </section>
          <?php endif; ?>
          <nav class="erm-translation-nav" aria-label="<?php echo esc_attr__('Research resource types', 'eduardo-research-manager'); ?>">
            <?php foreach ($types as $candidate=>$label) : ?>
              <a href="<?php echo esc_url($this->url(array('erm_translation_type'=>$candidate))); ?>"<?php if ($post_type === $candidate) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html((string) $label); ?></a>
            <?php endforeach; ?>
          </nav>
          <?php if (! is_wp_error($en) && ! is_wp_error($es)) : ?>
            <section class="erm-translation-panel">
              <h2><?php echo esc_html__('Translation candidates', 'eduardo-research-manager'); ?></h2>
              <p><?php echo esc_html__('Published eligible records in the current editor list (up to 200 per language). Unpaired does not necessarily mean a translation is missing; review each relationship.', 'eduardo-research-manager'); ?></p>
              <div class="erm-translation-grid">
                <?php foreach (array('English'=>$en,'Spanish'=>$es) as $label=>$candidates) : ?>
                  <?php $unpaired = array_filter($candidates, static fn(array $row): bool => empty($row['counterpart_exists']) || (int) ($row['counterpart_id'] ?? 0) <= 0); ?>
                  <div class="erm-translation-field">
                    <h3><?php echo esc_html($label); ?></h3>
                    <p><?php echo esc_html(sprintf(__('%d eligible records · %d without a linked counterpart', 'eduardo-research-manager'), count($candidates), count($unpaired))); ?></p>
                    <?php if ($unpaired) : ?>
                      <details><summary><?php echo esc_html__('Review unpaired records', 'eduardo-research-manager'); ?></summary>
                        <ul style="list-style:disc;padding-left:22px">
                          <?php foreach ($unpaired as $candidate) : ?><li><?php echo esc_html((string) $candidate['title'] . ' (#' . (int) $candidate['post_id'] . ')'); ?></li><?php endforeach; ?>
                        </ul>
                      </details>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endif; ?>

          <section class="erm-translation-panel">
          <h2><?php echo esc_html__('Current bilateral pairs', 'eduardo-research-manager'); ?></h2>
          <?php $pairs = ! is_wp_error($en) ? array_values(array_filter($en, static fn(array $row): bool => ! empty($row['counterpart_exists']) && (int) ($row['counterpart_id'] ?? 0) > 0)) : array(); ?>
          <?php if (! $pairs) : ?>
            <p><?php echo esc_html__('No bilateral EN/ES pairs exist for this Research resource type yet.', 'eduardo-research-manager'); ?></p>
          <?php else : ?>
            <div class="erm-translation-scroll" role="region" tabindex="0" aria-label="<?php echo esc_attr__('Current bilateral pairs', 'eduardo-research-manager'); ?>"><table class="widefat striped"><thead><tr><th scope="col">English</th><th scope="col">Spanish counterpart</th><th scope="col">Evidence</th><th scope="col">Action</th></tr></thead><tbody>
              <?php foreach ($pairs as $row) : ?>
                <?php $counterpart = $editor->inspect((int) $row['counterpart_id']); ?>
                <tr>
                  <td><strong><?php echo esc_html((string) $row['title']); ?></strong><br><code>#<?php echo esc_html((string) $row['post_id']); ?></code></td>
                  <td><?php if (! is_wp_error($counterpart)) : ?><strong><?php echo esc_html((string) $counterpart['title']); ?></strong><br><code>#<?php echo esc_html((string) $counterpart['post_id']); ?></code><?php else : ?><?php echo esc_html__('Unavailable', 'eduardo-research-manager'); ?><?php endif; ?></td>
                  <td><?php echo '' !== trim((string) ($row['evidence_reference'] ?? '')) ? esc_html((string) $row['evidence_reference']) : esc_html__('Editorial pairing / no academic evidence reference', 'eduardo-research-manager'); ?></td>
                  <td>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                      <input type="hidden" name="action" value="eduardo_research_manager_preview_translation">
                      <input type="hidden" name="translation_operation" value="unpair">
                      <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>">
                      <input type="hidden" name="post_id" value="<?php echo esc_attr((string) $row['post_id']); ?>">
                      <?php $this->render_nonce('erm_translation_preview'); ?>
                      <?php if ('post' !== $post_type) : ?>
                        <label><input type="checkbox" name="evidence_confirmed" value="1"> Confirm evidence change</label><br>
                        <label for="erm-translation-unpair-<?php echo esc_attr((string) $row['post_id']); ?>"><?php echo esc_html__('Evidence source for unpair', 'eduardo-research-manager'); ?></label><input id="erm-translation-unpair-<?php echo esc_attr((string) $row['post_id']); ?>" type="text" name="evidence_reference" class="regular-text" placeholder="Evidence/source for unpair">
                      <?php endif; ?>
                      <?php submit_button(__('Preview unpair', 'eduardo-research-manager'), 'secondary small', 'erm-translation-unpair-submit-' . (int) $row['post_id'], false); ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody></table></div>
          <?php endif; ?>

          </section>
          <section class="erm-translation-panel">
          <h2><?php echo esc_html(sprintf('Pair %s', (string) $types[$post_type])); ?></h2>
          <?php if (is_wp_error($en) || is_wp_error($es)) : ?>
            <div class="notice notice-error inline"><p><?php echo esc_html(is_wp_error($en) ? $en->get_error_message() : $es->get_error_message()); ?></p></div>
          <?php elseif (! $en || ! $es) : ?>
            <p><?php echo esc_html__('A published English and Spanish record are both required before a translation pair can be prepared.', 'eduardo-research-manager'); ?></p>
          <?php else : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:1000px">
              <input type="hidden" name="action" value="eduardo_research_manager_preview_translation">
              <input type="hidden" name="translation_operation" value="pair">
              <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>">
              <?php $this->render_nonce('erm_translation_preview'); ?>
              <div class="erm-translation-grid">
                <div class="erm-translation-field"><label for="erm-translation-en">English record</label><?php $this->candidate_select('erm-translation-en', 'first_id', $en); ?></div>
                <div class="erm-translation-field"><label for="erm-translation-es">Spanish record</label><?php $this->candidate_select('erm-translation-es', 'second_id', $es); ?></div>
              </div>
              <?php $this->render_evidence_fields($post_type); ?>
              <?php submit_button(__('Preview EN/ES pairing', 'eduardo-research-manager'), 'secondary', 'erm-translation-pair-submit', false); ?>
            </form>
          <?php endif; ?>

          </section>
        </div>
        <?php
    }

    private function render_nonce(string $action): void {
        echo str_replace(array(' id="_wpnonce"', ' id="_wp_http_referer"'), '', wp_nonce_field($action, '_wpnonce', true, false));
    }

    public function handle_preview(): void {
        $this->require_admin('erm_translation_preview');
        $operation = sanitize_key((string) wp_unslash($_POST['translation_operation'] ?? ''));
        $post_type = sanitize_key((string) wp_unslash($_POST['post_type'] ?? 'research_line'));
        $confirmed = ! empty($_POST['evidence_confirmed']);
        $reference = sanitize_text_field((string) wp_unslash($_POST['evidence_reference'] ?? ''));
        $args = array('erm_translation_type'=>$post_type);

        if ('pair' === $operation) {
            $first_id = absint($_POST['first_id'] ?? 0);
            $second_id = absint($_POST['second_id'] ?? 0);
            $prepared = Eduardo_Research_Manager::translation_editor()->preview_pair($first_id, $second_id, $confirmed, $reference);
        } elseif ('unpair' === $operation) {
            $post_id = absint($_POST['post_id'] ?? 0);
            $prepared = Eduardo_Research_Manager::translation_editor()->preview_unpair($post_id, $confirmed, $reference);
        } else {
            $this->redirect_notice('error', 'Unknown Translation editor operation.', $args);
        }

        if (is_wp_error($prepared)) {
            $this->redirect_notice('error', sprintf('Translation Preview failed: %s', $prepared->get_error_message()), $args);
        }
        set_transient($this->preview_key(), $prepared, 30 * MINUTE_IN_SECONDS);
        if ('already-matching' === (string) ($prepared['status'] ?? '')) {
            $message = 'Translation Preview verified: these records are already paired.';
        } elseif (empty($prepared['apply_allowed'])) {
            $message = 'Translation Preview prepared, but Apply is blocked by the evidence gate.';
        } else {
            $message = 'Translation Preview prepared and allowed. Review it before Apply.';
        }
        $this->redirect_notice(empty($prepared['apply_allowed']) ? 'warning' : 'success', $message, $args);
    }

    public function handle_apply(): void {
        $this->require_admin('erm_translation_apply');
        $prepared = get_transient($this->preview_key());
        if (! is_array($prepared)) {
            $this->redirect_notice('warning', 'The prepared Translation Preview expired or is unavailable. Prepare a new Preview before Apply.');
        }
        $first_id = absint($prepared['first_id'] ?? 0);
        $state = $first_id > 0 ? Eduardo_Research_Manager::translation_editor()->inspect($first_id) : new WP_Error('missing', 'Missing record.');
        $post_type = ! is_wp_error($state) ? (string) ($state['post_type'] ?? 'research_line') : 'research_line';
        $args = array('erm_translation_type'=>$post_type);

        $result = Eduardo_Research_Manager::translation_editor()->apply_preview($prepared);
        if (is_wp_error($result)) {
            if ('research_manager_translation_editor_stale_preview' === $result->get_error_code()) { delete_transient($this->preview_key()); }
            $this->redirect_notice('error', sprintf('Translation Apply failed: %s', $result->get_error_message()), $args);
        }
        delete_transient($this->preview_key());
        $snapshot_id = sanitize_text_field((string) ($result['snapshot_id'] ?? ''));
        if ('' !== $snapshot_id) {
            set_transient($this->edit_key(), array(
                'post_type'=>$post_type,
                'operation'=>(string) ($result['operation'] ?? $prepared['operation'] ?? ''),
                'first_id'=>absint($result['first_id'] ?? $first_id),
                'second_id'=>absint($result['second_id'] ?? $prepared['second_id'] ?? 0),
                'snapshot_id'=>$snapshot_id,
                'plan_id'=>(string) ($result['plan_id'] ?? ''),
                'applied_at'=>gmdate(DATE_W3C),
            ), DAY_IN_SECONDS);
            $this->redirect_notice('success', 'Translation relationship change applied and verified. A reversible snapshot is available.', $args);
        }
        $this->redirect_notice('success', 'Translation relationship already matched the prepared Preview. No mutation was required.', $args);
    }

    public function handle_rollback(): void {
        $this->require_admin('erm_translation_rollback');
        $edit = get_transient($this->edit_key());
        if (! is_array($edit) || empty($edit['snapshot_id'])) {
            $this->redirect_notice('warning', 'No reversible Translation edit is available.');
        }
        $result = Eduardo_Research_Manager::translation_editor()->rollback((string) $edit['snapshot_id']);
        $args = array('erm_translation_type'=>sanitize_key((string) ($edit['post_type'] ?? 'research_line')));
        if (is_wp_error($result)) {
            $this->redirect_notice('error', sprintf('Translation rollback failed: %s', $result->get_error_message()), $args);
        }
        delete_transient($this->edit_key());
        $this->redirect_notice('success', 'Latest Translation edit rolled back successfully.', $args);
    }

    private function candidate_select(string $id, string $name, array $rows): void {
        echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" required>';
        echo '<option value="">Select a published record</option>';
        foreach ($rows as $row) {
            $suffix = ! empty($row['counterpart_exists']) ? ' — paired #' . absint($row['counterpart_id']) : ' — unpaired';
            echo '<option value="' . esc_attr((string) $row['post_id']) . '">' . esc_html((string) $row['title'] . ' (#' . (int) $row['post_id'] . ')' . $suffix) . '</option>';
        }
        echo '</select>';
    }

    private function render_evidence_fields(string $post_type): void {
        echo '<fieldset style="border:1px solid #c3c4c7;padding:12px 16px;margin:16px 0;max-width:900px"><legend><strong>Translation evidence gate</strong></legend>';
        if ('post' === $post_type) {
            echo '<p>Research Insight translation pairing is an editorial relationship. It is reviewed but does not require academic evidence confirmation.</p>';
        } else {
            echo '<label style="display:block;margin-bottom:8px"><input type="checkbox" name="evidence_confirmed" value="1"> I confirm that these EN/ES records are translations of the same Research object.</label>';
            echo '<label for="erm-translation-evidence"><strong>Evidence source / reference</strong></label><br>';
            echo '<input id="erm-translation-evidence" aria-describedby="erm-translation-evidence-help" class="regular-text" style="width:100%;max-width:760px" type="text" name="evidence_reference" placeholder="Controlled document, repository record, DOI metadata or verification note">';
            echo '<p class="description" id="erm-translation-evidence-help">Structured Research pairings and unpairings remain blocked until the relationship change has an explicit verification reference.</p>';
        }
        echo '</fieldset>';
    }

    private function require_admin(string $nonce_action): void {
        if (! current_user_can('manage_options')) { wp_die('Forbidden', '', array('response'=>403)); }
        check_admin_referer($nonce_action);
    }

    private function preview_key(): string { return self::PREVIEW_PREFIX . get_current_user_id(); }
    private function edit_key(): string { return self::EDIT_PREFIX . get_current_user_id(); }
    private function notice_key(): string { return self::NOTICE_PREFIX . get_current_user_id(); }

    private function pull_notice(): array {
        $notice = get_transient($this->notice_key());
        delete_transient($this->notice_key());
        return is_array($notice) ? $notice : array();
    }

    private function redirect_notice(string $type, string $message, array $args = array()): never {
        $type = in_array($type, array('success','warning','error','info'), true) ? $type : 'info';
        set_transient($this->notice_key(), array('type'=>$type,'message'=>$message), 5 * MINUTE_IN_SECONDS);
        wp_safe_redirect($this->url($args));
        exit;
    }

    private function url(array $args = array()): string {
        return add_query_arg(array_merge(array('page'=>'eduardo-research-translations'), $args), admin_url('tools.php'));
    }
}
