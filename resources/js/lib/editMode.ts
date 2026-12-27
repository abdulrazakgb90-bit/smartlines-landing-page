/**
 * The only editor code that ships to the public site: a switch and a hook.
 *
 * Block components mark editable text with `v-edit="'path'"`. For visitors the directive
 * does nothing. The editor canvas (a separate bundle only signed-in editors load) turns it
 * on and reads the attributes below.
 */
export const editMode = { active: false };
