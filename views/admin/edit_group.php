<?php
/**
 * @var AdminController $controller
 * @var \MosesConnector\Models\BaseGroup $group
 * @var string $semester_id
 * @var MultiPersonSearch $mps
 */
?>
<form action="<?= $controller->store_group($group) ?>"
      method="post"
      class="default"
      data-vue-plugin-app="BaseGroupEditor"
      data-vue-plugin-app-data="<?= htmlReady(json_encode([
          'group' => $group,
          'searchUrl' => $controller->search_users()
      ])) ?>"
      v-cloak
>
<? if ($group->isNew()): ?>
    <input type="hidden" name="semester_id" value="<?= htmlReady($semester_id) ?>">
<? endif; ?>

    <fieldset>
        <legend>
        <? if ($group->isNew()): ?>
            <?= _('Neue Basisgruppe anlegen') ?>
        <? else: ?>
            <?= _('Basisgruppe bearbeiten') ?>
        <? endif; ?>
        </legend>

        <label>
            <span class="required"><?= _('Name') ?></span>
            <input type="text" name="name" v-model.trim="group.name">
        </label>
    </fieldset>

    <fieldset>
        <legend><?= _('Personen') ?></legend>

        <label class="user-search">
            <input type="text"
                   v-model.trim="needle"
                   placeholder="<?= _('Personen suchen, um sie der Gruppe hinzuzufügen') ?>"
            >
            <button class="as-link reset-search" @click="resetSearch()" v-if="needle.length > 0">
                <?= Icon::create('decline')->asImg(16) ?>
            </button>
        </label>

        <transition name="slide-fade">
            <ul v-if="searched">
                <li v-for="user in searchResults" :key="`search-result-${user.id}`">
                    <button class="as-link" @click.prevent="addMember(user); resetSearch();">
                        {{ user.first_name }} {{ user.last_name }}
                    </button>
                </li>
            </ul>
        </transition>

        <table class="default">
            <colgroup>
                <col style="width: 40px">
                <col>
                <col style="width: 100px">
            </colgroup>
            <thead>
                <tr>
                    <th></th>
                    <th><?= _('Name') ?></th>
                    <th class="actions"><?= _('Aktionen') ?></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="member in sortedMembers" :key="`member-${member.user.id}`">
                    <td>
                        <input type="hidden" name="members[]" :value="member.user.id">
                        <a :href="getURLToUserProfile(member.user)">
                            <img :src="member.user.avatar" style="width: 32px; height: 32px">
                        </a>
                    </td>
                    <td>
                        <a :href="getURLToUserProfile(member.user)">
                            {{ member.user.first_name }} {{ member.user.last_name }}
                        </a>
                    </td>
                    <td class="actions">
                        <button class="as-link" @click.prevent="removeMember(member)">
                            <?= Icon::create('trash') ?>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </fieldset>

    <footer>
        <?= Studip\Button::createAccept(_('Speichern')) ?>
        <?= Studip\LinkButton::createCancel(
            _('Abbrechen'),
            $controller->groupsURL()
        ) ?>
    </footer>
</form>
