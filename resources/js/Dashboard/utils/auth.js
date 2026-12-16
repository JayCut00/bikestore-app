const LOGOUT_DISABLED_EMAIL = 'werkstatt@kettenblatt.test';

export function canUserLogOut(user) {
    return user?.email?.toLowerCase() !== LOGOUT_DISABLED_EMAIL;
}
