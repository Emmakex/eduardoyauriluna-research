<?php
/** Structured authoring UI for verified academic identity and Theme evidence records. */
declare(strict_types=1);

if (! defined('ABSPATH')) { exit; }

final class Eduardo_Research_Manager_Evidence_Admin {
    private const PREVIEW_PREFIX = 'eduardo_research_manager_evidence_preview_';
    private const EDIT_PREFIX = 'eduardo_research_manager_evidence_edit_';
    private const NOTICE_PREFIX = 'eduardo_research_manager_evidence_notice_';

    public function register(): void {
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_post_eduardo_research_manager_preview_evidence', array($this, 'handle_preview'));
        add_action('admin_post_eduardo_research_manager_apply_evidence_preview', array($this, 'handle_apply'));
        add_action('admin_post_eduardo_research_manager_rollback_evidence_edit', array($this, 'handle_rollback'));
    }

    public function menu(): void {
        add_management_page(
            'Research Evidence',
            'Research Evidence',
            'manage_options',
            'eduardo-research-evidence',
            array($this, 'render')
        );
    }

    public function render(): void {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access Research Evidence.', 'eduardo-research-manager'));
        }

        $editor = Eduardo_Research_Manager::evidence_editor();
        $groups = $editor->groups();
        $group = isset($_GET['erm_evidence_group']) ? sanitize_key((string) wp_unslash($_GET['erm_evidence_group'])) : 'profile';
        if (! isset($groups[$group])) { $group = 'profile'; }
        $records = $editor->records($group);
        $identity = $editor->identity();
        $selected_id = isset($_GET['erm_evidence_id']) ? sanitize_key((string) wp_unslash($_GET['erm_evidence_id'])) : '';
        $selected = '' !== $selected_id ? $editor->inspect_record($group, $selected_id) : null;
        $prepared = get_transient($this->preview_key());
        $prepared = is_array($prepared) ? $prepared : array();
        $last_edit = get_transient($this->edit_key());
        $last_edit = is_array($last_edit) ? $last_edit : array();
        $notice = $this->pull_notice();
        ?>
        <div class="wrap erm-evidence-workspace" id="erm-evidence-workspace">
          <style>
            .erm-evidence-workspace { max-width:1440px; }
            .erm-evidence-workspace *, .erm-evidence-workspace *::before, .erm-evidence-workspace *::after { box-sizing:border-box; }
            .erm-evidence-workspace .erm-evidence-panel { min-width:0; margin:16px 0; padding:20px; background:#fff; border:1px solid #c3c4c7; border-radius:6px; }
            .erm-evidence-workspace .erm-evidence-panel > h2, .erm-evidence-workspace .erm-evidence-panel > h3 { margin-top:0; }
            .erm-evidence-workspace .erm-evidence-group-nav { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr)); gap:8px; margin:12px 0; }
            .erm-evidence-workspace .erm-evidence-group-nav a { display:block; min-height:40px; padding:10px 12px; border:1px solid #8c8f94; border-radius:4px; background:#fff; color:#135e96; text-decoration:none; overflow-wrap:anywhere; }
            .erm-evidence-workspace .erm-evidence-group-nav a[aria-current="page"] { background:#135e96; color:#fff; font-weight:600; border-color:#135e96; }
            .erm-evidence-workspace .erm-evidence-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:16px; }
            .erm-evidence-workspace .erm-evidence-field { min-width:0; }
            .erm-evidence-workspace .erm-evidence-field label { display:block; font-weight:600; margin-bottom:5px; }
            .erm-evidence-workspace .erm-evidence-field input, .erm-evidence-workspace .erm-evidence-field textarea, .erm-evidence-workspace .erm-evidence-field select { width:100%; max-width:100%; min-width:0; }
            .erm-evidence-workspace .erm-evidence-full { grid-column:1/-1; }
            .erm-evidence-workspace summary { cursor:pointer; padding:10px 0; font-weight:600; }
            .erm-evidence-workspace .button { min-height:36px; white-space:normal; line-height:1.5; padding-top:6px; padding-bottom:6px; }
            .erm-evidence-workspace a:focus-visible, .erm-evidence-workspace summary:focus-visible, .erm-evidence-workspace input:focus-visible, .erm-evidence-workspace select:focus-visible, .erm-evidence-workspace textarea:focus-visible, .erm-evidence-workspace .erm-evidence-scroll:focus-visible { outline:3px solid #2271b1; outline-offset:3px; }
            .erm-evidence-workspace code, .erm-evidence-workspace td, .erm-evidence-workspace th { overflow-wrap:anywhere; white-space:normal; }
            .erm-evidence-workspace .erm-evidence-scroll { overflow-x:auto; max-width:100%; }
            .erm-evidence-workspace .erm-evidence-scroll table { min-width:520px; }
            .erm-evidence-workspace fieldset { min-width:0; }
            @media (max-width:782px) {
              .erm-evidence-workspace .erm-evidence-panel { padding:14px; }
              .erm-evidence-workspace .erm-evidence-grid { grid-template-columns:1fr; }
            }
          </style>
          <h1><?php echo esc_html__('Research Evidence', 'eduardo-research-manager'); ?></h1>
          <p><?php echo esc_html__('Control the academic identity and evidence records that feed the Theme-owned About, Research, CV, Contact and scholarly SEO surfaces. Verified claims require an explicit source before Apply.', 'eduardo-research-manager'); ?></p>

          <?php if ($notice) : ?><div class="notice notice-<?php echo esc_attr((string) $notice['type']); ?> is-dismissible"><p><?php echo esc_html((string) $notice['message']); ?></p></div><?php endif; ?>

          <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=eduardo-research-workspace')); ?>"><?php echo esc_html__('Back to Research Dashboard', 'eduardo-research-manager'); ?></a></p>
          <?php if ($prepared) : ?>
            <section class="erm-evidence-panel">
            <h2><?php echo esc_html__('Prepared Academic Evidence change', 'eduardo-research-manager'); ?></h2>
            <?php $actions = is_array($prepared['plan']['actions'] ?? null) ? count($prepared['plan']['actions']) : 0; ?>
            <table class="widefat striped" style="max-width:900px"><tbody>
              <tr><th scope="row">Resource</th><td><?php echo esc_html(strtoupper((string) ($prepared['resource'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Operation</th><td><?php echo esc_html(strtoupper((string) ($prepared['operation'] ?? ''))); ?></td></tr>
              <?php if (! empty($prepared['group'])) : ?><tr><th scope="row">Group</th><td><?php echo esc_html(strtoupper((string) $prepared['group'])); ?></td></tr><?php endif; ?>
              <tr><th scope="row">Status</th><td><?php echo esc_html(strtoupper((string) ($prepared['status'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Risk</th><td><?php echo esc_html(strtoupper((string) ($prepared['risk'] ?? ''))); ?></td></tr>
              <tr><th scope="row">Mutation actions</th><td><?php echo esc_html((string) $actions); ?></td></tr>
              <tr><th scope="row">Apply gate</th><td><?php echo ! empty($prepared['apply_allowed']) ? esc_html__('Allowed', 'eduardo-research-manager') : esc_html__('Blocked', 'eduardo-research-manager'); ?></td></tr>
              <?php if (empty($prepared['apply_allowed']) && '' !== (string) ($prepared['apply_blocker'] ?? '')) : ?><tr><th scope="row">Blocker</th><td><?php echo esc_html((string) $prepared['apply_blocker']); ?></td></tr><?php endif; ?>
              <tr><th scope="row">Plan ID</th><td><code><?php echo esc_html((string) ($prepared['plan_id'] ?? '')); ?></code></td></tr>
            </tbody></table>
            <?php if ('already-matching' === (string) ($prepared['status'] ?? '')) : ?>
              <p><strong><?php echo esc_html__('No mutation required: the stored academic evidence already matches this Preview.', 'eduardo-research-manager'); ?></strong></p>
            <?php elseif (! empty($prepared['apply_allowed'])) : ?>
              <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:12px"><input type="hidden" name="action" value="eduardo_research_manager_apply_evidence_preview"><?php $this->render_nonce('erm_evidence_apply'); ?><?php submit_button(__('Apply prepared Academic Evidence change', 'eduardo-research-manager'), 'primary', 'erm-evidence-apply', false); ?></form>
            <?php else : ?>
              <p><strong><?php echo esc_html__('Apply is blocked. Confirm the academic evidence and provide its source/reference, then prepare a new Preview.', 'eduardo-research-manager'); ?></strong></p>
            <?php endif; ?>
            </section>
          <?php endif; ?>

          <?php if ($last_edit && ! empty($last_edit['snapshot_id'])) : ?>
            <section class="erm-evidence-panel">
            <h2><?php echo esc_html__('Latest reversible Academic Evidence edit', 'eduardo-research-manager'); ?></h2>
            <p><strong><?php echo esc_html(strtoupper((string) ($last_edit['resource'] ?? ''))); ?> / <?php echo esc_html(strtoupper((string) ($last_edit['operation'] ?? ''))); ?></strong> — <?php echo esc_html((string) ($last_edit['applied_at'] ?? '')); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="eduardo_research_manager_rollback_evidence_edit"><?php $this->render_nonce('erm_evidence_rollback'); ?><?php submit_button(__('Rollback latest Academic Evidence edit', 'eduardo-research-manager'), 'secondary', 'erm-evidence-rollback', false); ?></form>
            </section>
          <?php endif; ?>
          <details class="erm-evidence-panel">
          <summary><?php echo esc_html__('Verified academic identity', 'eduardo-research-manager'); ?></summary>
          <?php if (is_wp_error($identity)) : ?>
            <div class="notice notice-error inline"><p><?php echo esc_html($identity->get_error_message()); ?></p></div>
          <?php else : ?>
            <p><?php echo esc_html__('This name is the canonical Person identity used by the Theme for scholarly structured data. The canonical URL remains the site home URL.', 'eduardo-research-manager'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:900px">
              <input type="hidden" name="action" value="eduardo_research_manager_preview_evidence">
              <input type="hidden" name="evidence_operation" value="identity">
              <?php $this->render_nonce('erm_evidence_preview'); ?>
              <table class="form-table" role="presentation"><tbody>
                <tr><th scope="row"><label for="erm-evidence-identity-name">Researcher name</label></th><td><input id="erm-evidence-identity-name" class="regular-text" style="width:100%;max-width:680px" type="text" name="identity_name" required value="<?php echo esc_attr((string) $identity['name']); ?>"></td></tr>
                <tr><th scope="row">Canonical URL</th><td><code><?php echo esc_html((string) $identity['url']); ?></code></td></tr>
                <tr><th scope="row">Last verification</th><td><?php echo '' !== (string) $identity['verified_at'] ? esc_html((string) $identity['verified_at']) : esc_html__('Not yet persisted as verified identity', 'eduardo-research-manager'); ?></td></tr>
                <tr><th scope="row">Stored evidence reference</th><td><?php echo '' !== (string) $identity['evidence_reference'] ? esc_html((string) $identity['evidence_reference']) : '—'; ?></td></tr>
              </tbody></table>
              <?php $this->render_gate('identity'); ?>
              <?php submit_button(__('Preview academic identity', 'eduardo-research-manager'), 'secondary', 'erm-evidence-preview-identity', false); ?>
            </form>
          <?php endif; ?>

          </details>
          <h2><?php echo esc_html__('Evidence groups', 'eduardo-research-manager'); ?></h2>
          <nav aria-label="<?php echo esc_attr__('Academic evidence groups', 'eduardo-research-manager'); ?>" class="erm-evidence-group-nav">
            <?php foreach ($groups as $key => $spec) : ?>
              <a href="<?php echo esc_url($this->url(array('erm_evidence_group'=>$key))); ?>"<?php if ($group === $key) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html((string) $spec['label']); ?></a>
            <?php endforeach; ?>
          </nav>
          <p><strong><?php echo esc_html((string) $groups[$group]['label']); ?></strong> — <?php echo esc_html(sprintf('Theme surfaces: %s', implode(', ', (array) $groups[$group]['surfaces']))); ?></p>

          <section class="erm-evidence-panel">
          <h3><?php echo esc_html__('Existing evidence records', 'eduardo-research-manager'); ?></h3>
          <?php if (is_wp_error($records)) : ?>
            <div class="notice notice-error inline"><p><?php echo esc_html($records->get_error_message()); ?></p></div>
          <?php elseif (! $records) : ?>
            <p><?php echo esc_html__('No evidence records exist in this group yet.', 'eduardo-research-manager'); ?></p>
          <?php else : ?>
            <div class="erm-evidence-scroll" role="region" tabindex="0" aria-label="<?php echo esc_attr__('Existing evidence records', 'eduardo-research-manager'); ?>"><table class="widefat striped"><thead><tr><th scope="col">Record</th><th scope="col">Status</th><th scope="col">Evidence source</th><th scope="col">Action</th></tr></thead><tbody>
              <?php foreach ($records as $record) : ?>
                <tr>
                  <td><strong><?php echo esc_html($this->record_title($record)); ?></strong><br><code><?php echo esc_html((string) $record['record_id']); ?></code></td>
                  <td><?php echo esc_html(strtoupper((string) ($record['status'] ?? 'unverified'))); ?></td>
                  <td><?php echo '' !== trim((string) ($record['evidence_reference'] ?? '')) ? esc_html((string) $record['evidence_reference']) : '—'; ?></td>
                  <td><a href="<?php echo esc_url($this->url(array('erm_evidence_group'=>$group,'erm_evidence_id'=>(string) $record['record_id']))); ?>"><?php echo esc_html(sprintf(__('Edit evidence: %s', 'eduardo-research-manager'), $this->record_title($record))); ?></a></td>
                </tr>
              <?php endforeach; ?>
            </tbody></table></div>
          <?php endif; ?>

          </section>
          <details class="erm-evidence-panel"<?php if ('' === $selected_id) : ?> open<?php endif; ?>>
          <summary><?php echo esc_html(sprintf('Create %s evidence', (string) $groups[$group]['label'])); ?></summary>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:1100px">
            <input type="hidden" name="action" value="eduardo_research_manager_preview_evidence">
            <input type="hidden" name="evidence_operation" value="record">
            <input type="hidden" name="evidence_group" value="<?php echo esc_attr($group); ?>">
            <input type="hidden" name="record_id" value="">
            <?php $this->render_nonce('erm_evidence_preview'); ?>
            <?php $this->render_record_fields(array('status'=>'unverified'), 'create', $group); ?>
            <?php $this->render_gate('record', 'create'); ?>
            <?php submit_button(__('Preview new evidence record', 'eduardo-research-manager'), 'secondary', 'erm-evidence-preview-create', false); ?>
          </form>

          </details>
          <?php if ('' !== $selected_id) : ?>
            <section class="erm-evidence-panel">
            <h3><?php echo esc_html__('Edit selected evidence record', 'eduardo-research-manager'); ?></h3>
            <?php if (is_wp_error($selected)) : ?>
              <div class="notice notice-error inline"><p><?php echo esc_html($selected->get_error_message()); ?></p></div>
            <?php else : ?>
              <p><strong><?php echo esc_html($this->record_title($selected)); ?></strong> — <code><?php echo esc_html($selected_id); ?></code></p>
              <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:1100px">
                <input type="hidden" name="action" value="eduardo_research_manager_preview_evidence">
                <input type="hidden" name="evidence_operation" value="record">
                <input type="hidden" name="evidence_group" value="<?php echo esc_attr($group); ?>">
                <input type="hidden" name="record_id" value="<?php echo esc_attr($selected_id); ?>">
                <?php $this->render_nonce('erm_evidence_preview'); ?>
                <?php $this->render_record_fields($selected, 'edit', $group); ?>
                <?php $this->render_gate('record', 'edit'); ?>
                <?php submit_button(__('Preview evidence changes', 'eduardo-research-manager'), 'secondary', 'erm-evidence-preview-edit', false); ?>
              </form>

              <details class="erm-evidence-panel">
              <summary><?php echo esc_html__('Delete evidence record', 'eduardo-research-manager'); ?></summary>
              <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="eduardo_research_manager_preview_evidence">
                <input type="hidden" name="evidence_operation" value="delete">
                <input type="hidden" name="evidence_group" value="<?php echo esc_attr($group); ?>">
                <input type="hidden" name="record_id" value="<?php echo esc_attr($selected_id); ?>">
                <?php $this->render_nonce('erm_evidence_preview'); ?>
                <?php $this->render_gate('delete'); ?>
                <?php submit_button(__('Preview evidence deletion', 'eduardo-research-manager'), 'delete', 'erm-evidence-preview-delete', false); ?>
              </form>
              </details>
            <?php endif; ?>
            </section>
          <?php endif; ?>

        </div>
        <?php
    }

    public function handle_preview(): void {
        $this->require_admin('erm_evidence_preview');
        $operation = sanitize_key((string) wp_unslash($_POST['evidence_operation'] ?? ''));
        $confirmed = ! empty($_POST['evidence_confirmed']);
        $reference = sanitize_text_field((string) wp_unslash($_POST['evidence_reference'] ?? ''));
        $args = array();

        if ('identity' === $operation) {
            $prepared = Eduardo_Research_Manager::evidence_editor()->preview_identity(
                sanitize_text_field((string) wp_unslash($_POST['identity_name'] ?? '')),
                $confirmed,
                $reference
            );
        } elseif ('record' === $operation) {
            $group = sanitize_key((string) wp_unslash($_POST['evidence_group'] ?? ''));
            $record_id = sanitize_key((string) wp_unslash($_POST['record_id'] ?? ''));
            $args['erm_evidence_group'] = $group;
            if ('' !== $record_id) { $args['erm_evidence_id'] = $record_id; }
            $prepared = Eduardo_Research_Manager::evidence_editor()->preview_record($group, $record_id, $this->record_data($_POST), $confirmed, $reference);
        } elseif ('delete' === $operation) {
            $group = sanitize_key((string) wp_unslash($_POST['evidence_group'] ?? ''));
            $record_id = sanitize_key((string) wp_unslash($_POST['record_id'] ?? ''));
            $args = array('erm_evidence_group'=>$group,'erm_evidence_id'=>$record_id);
            $prepared = Eduardo_Research_Manager::evidence_editor()->preview_delete_record($group, $record_id, $confirmed, $reference);
        } else {
            $this->redirect_notice('error', 'Unknown Academic Evidence editor operation.');
        }

        if (is_wp_error($prepared)) {
            $this->redirect_notice('error', sprintf('Academic Evidence Preview failed: %s', $prepared->get_error_message()), $args);
        }
        set_transient($this->preview_key(), $prepared, 30 * MINUTE_IN_SECONDS);
        if ('already-matching' === (string) ($prepared['status'] ?? '')) {
            $message = 'Academic Evidence Preview verified: no mutation is required.';
        } elseif (empty($prepared['apply_allowed'])) {
            $message = 'Academic Evidence Preview prepared, but Apply is blocked by the evidence gate.';
        } else {
            $message = 'Academic Evidence Preview prepared and allowed. Review it before Apply.';
        }
        $this->redirect_notice(empty($prepared['apply_allowed']) ? 'warning' : 'success', $message, $args);
    }

    public function handle_apply(): void {
        $this->require_admin('erm_evidence_apply');
        $prepared = get_transient($this->preview_key());
        if (! is_array($prepared)) {
            $this->redirect_notice('warning', 'The prepared Academic Evidence Preview expired or is unavailable. Prepare a new Preview before Apply.');
        }
        $args = array();
        if (! empty($prepared['group'])) { $args['erm_evidence_group'] = sanitize_key((string) $prepared['group']); }
        if (! empty($prepared['record_id']) && 'delete' !== (string) ($prepared['operation'] ?? '')) { $args['erm_evidence_id'] = sanitize_key((string) $prepared['record_id']); }
        $result = Eduardo_Research_Manager::evidence_editor()->apply_preview($prepared);
        if (is_wp_error($result)) {
            if ('research_manager_evidence_stale_preview' === $result->get_error_code()) { delete_transient($this->preview_key()); }
            $this->redirect_notice('error', sprintf('Academic Evidence Apply failed: %s', $result->get_error_message()), $args);
        }
        delete_transient($this->preview_key());
        $snapshot_id = sanitize_text_field((string) ($result['snapshot_id'] ?? ''));
        if ('' !== $snapshot_id) {
            set_transient($this->edit_key(), array(
                'resource'=>(string) ($result['resource'] ?? $prepared['resource'] ?? ''),
                'operation'=>(string) ($result['operation'] ?? $prepared['operation'] ?? ''),
                'group'=>(string) ($result['group'] ?? $prepared['group'] ?? ''),
                'record_id'=>(string) ($result['record_id'] ?? $prepared['record_id'] ?? ''),
                'snapshot_id'=>$snapshot_id,
                'plan_id'=>(string) ($result['plan_id'] ?? ''),
                'applied_at'=>gmdate(DATE_W3C),
            ), DAY_IN_SECONDS);
            $this->redirect_notice('success', 'Academic Evidence change applied and verified. A reversible snapshot is available.', $args);
        }
        $this->redirect_notice('success', 'Academic Evidence already matched the prepared Preview. No mutation was required.', $args);
    }

    public function handle_rollback(): void {
        $this->require_admin('erm_evidence_rollback');
        $edit = get_transient($this->edit_key());
        if (! is_array($edit) || empty($edit['snapshot_id'])) {
            $this->redirect_notice('warning', 'No reversible Academic Evidence edit is available.');
        }
        $result = Eduardo_Research_Manager::evidence_editor()->rollback((string) $edit['snapshot_id']);
        $args = array();
        if (! empty($edit['group'])) { $args['erm_evidence_group'] = sanitize_key((string) $edit['group']); }
        if ('delete' !== (string) ($edit['operation'] ?? '') && ! empty($edit['record_id'])) { $args['erm_evidence_id'] = sanitize_key((string) $edit['record_id']); }
        if (is_wp_error($result)) {
            $this->redirect_notice('error', sprintf('Academic Evidence rollback failed: %s', $result->get_error_message()), $args);
        }
        delete_transient($this->edit_key());
        $this->redirect_notice('success', 'Latest Academic Evidence edit rolled back successfully.', $args);
    }

    private function render_record_fields(array $record, string $context, string $group): void {
        $translation = isset($record['translations']['es']) && is_array($record['translations']['es']) ? $record['translations']['es'] : array();
        $labels = array('title'=>'Title','label'=>'Label','value'=>'Value','period'=>'Period','date'=>'Date','dates'=>'Dates','start_date'=>'Start date','end_date'=>'End date','organization'=>'Organization','institution'=>'Institution','company'=>'Company','affiliation'=>'Affiliation','url'=>'Public URL');
        $primary = match ($group) {
            'identifiers' => array('label','value','url','title'),
            'education' => array('title','institution','period','url'),
            'experience' => array('title','company','period','url'),
            'affiliations' => array('title','affiliation','organization','url'),
            'contact' => array('label','value','url'),
            default => array('title','label','url'),
        };
        $advanced = array_diff(array_keys($labels), $primary);
        $status_id = 'erm-evidence-' . $context . '-status';
        echo '<div class="erm-evidence-grid">';
        echo '<div class="erm-evidence-field erm-evidence-full"><label for="' . esc_attr($status_id) . '">Evidence status</label><select id="' . esc_attr($status_id) . '" name="status" aria-describedby="' . esc_attr($status_id . '-help') . '"><option value="unverified" ' . selected((string) ($record['status'] ?? 'unverified'), 'unverified', false) . '>UNVERIFIED</option><option value="verified" ' . selected((string) ($record['status'] ?? ''), 'verified', false) . '>VERIFIED</option></select><p class="description" id="' . esc_attr($status_id . '-help') . '">Only VERIFIED records are exposed by public Theme evidence surfaces.</p></div>';
        foreach ($primary as $name) {
            $this->text_row($labels[$name], $name, (string) ($record[$name] ?? ''), $context);
        }
        $this->textarea_row('Summary', 'summary', (string) ($record['summary'] ?? ''), 4, $context);
        echo '</div><details><summary>' . esc_html__('Additional record fields', 'eduardo-research-manager') . '</summary><div class="erm-evidence-grid">';
        foreach ($advanced as $name) {
            $this->text_row($labels[$name], $name, (string) ($record[$name] ?? ''), $context);
        }
        echo '</div></details><details><summary>' . esc_html__('Spanish translation', 'eduardo-research-manager') . '</summary><p class="description">' . esc_html__('The English/base record remains canonical; these overrides feed Spanish Theme surfaces.', 'eduardo-research-manager') . '</p><div class="erm-evidence-grid">';
        foreach (array('title'=>'Title ES','label'=>'Label ES','value'=>'Value ES','period'=>'Period ES','organization'=>'Organization ES','institution'=>'Institution ES','company'=>'Company ES','affiliation'=>'Affiliation ES') as $name => $label) {
            $this->text_row($label, 'es_' . $name, (string) ($translation[$name] ?? ''), $context);
        }
        $this->textarea_row('Summary ES', 'es_summary', (string) ($translation['summary'] ?? ''), 4, $context);
        echo '</div></details>';
    }

    private function record_data(array $source): array {
        $data = array('status'=>sanitize_key($this->scalar($source, 'status', 'unverified')));
        foreach (array('title','label','value','period','date','dates','start_date','end_date','organization','institution','company','affiliation','url','summary') as $field) {
            $data[$field] = $this->scalar($source, $field);
        }
        $translation = array();
        foreach (array('title','label','value','period','organization','institution','company','affiliation','summary') as $field) {
            $translation[$field] = $this->scalar($source, 'es_' . $field);
        }
        $data['translations'] = array('es'=>$translation);
        return $data;
    }

    private function render_gate(string $context, string $form = ''): void {
        $id = 'erm-evidence-reference-' . ('' !== $form ? $form : $context);
        echo '<fieldset style="border:1px solid #c3c4c7;padding:12px 16px;margin:16px 0;max-width:900px"><legend><strong>Academic evidence gate</strong></legend>';
        echo '<label style="display:block;margin-bottom:8px"><input type="checkbox" name="evidence_confirmed" value="1"> I confirm that this ' . esc_html($context) . ' change is supported by the source/reference below.</label>';
        echo '<label for="' . esc_attr($id) . '"><strong>Evidence source / reference</strong></label><br>';
        echo '<input id="' . esc_attr($id) . '" aria-describedby="' . esc_attr($id . '-help') . '" class="regular-text" style="width:100%;max-width:760px" type="text" name="evidence_reference" placeholder="DOI, ORCID record, institutional page, controlled CV source, repository, dataset or verification note">';
        echo '<p class="description" id="' . esc_attr($id . '-help') . '">Apply remains blocked until confirmation is explicit and the verification reference is non-empty.</p></fieldset>';
    }

    private function record_title(array $record): string {
        foreach (array('title','label','value','url') as $field) {
            if (isset($record[$field]) && is_scalar($record[$field]) && '' !== trim((string) $record[$field])) { return trim((string) $record[$field]); }
        }
        return 'Evidence record';
    }

    private function text_row(string $label, string $name, string $value, string $context): void {
        $id = 'erm-evidence-' . $context . '-' . $name;
        echo '<div class="erm-evidence-field"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label><input id="' . esc_attr($id) . '" class="regular-text" type="text" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"></div>';
    }

    private function textarea_row(string $label, string $name, string $value, int $rows, string $context): void {
        $id = 'erm-evidence-' . $context . '-' . $name;
        echo '<div class="erm-evidence-field erm-evidence-full"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label><textarea id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="' . esc_attr((string) $rows) . '">' . esc_textarea($value) . '</textarea></div>';
    }

    private function render_nonce(string $action): void {
        // WordPress repeats the same hidden input IDs across forms. Preserve names and values.
        echo str_replace(array(' id="_wpnonce"', ' id="_wp_http_referer"'), '', wp_nonce_field($action, '_wpnonce', true, false));
    }

    private function scalar(array $source, string $key, string $default = ''): string {
        $value = $source[$key] ?? $default;
        if (is_array($value) || is_object($value)) { return $default; }
        return (string) wp_unslash((string) $value);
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
        return add_query_arg(array_merge(array('page'=>'eduardo-research-evidence'), $args), admin_url('tools.php'));
    }
}
