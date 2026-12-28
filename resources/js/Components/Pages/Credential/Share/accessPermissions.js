export const isCredentialOwner = (credential, user) =>
    credential?.owner_profile_id != null &&
    user?.profile_id != null &&
    String(credential.owner_profile_id) === String(user.profile_id);

export const canManageCredentialAccess = (credential, user, permissions = []) =>
    Boolean(
        user?.isAdmin ||
        isCredentialOwner(credential, user) ||
        (permissions?.includes("update-credentials") &&
            ["editor", "moderator"].includes(
                credential?.current_user_access_level,
            )),
    );

export const canDeleteCredential = (credential, user, permissions = []) =>
    Boolean(
        user?.isAdmin ||
        isCredentialOwner(credential, user) ||
        (permissions?.includes("delete-credentials") &&
            ["editor", "moderator"].includes(
                credential?.current_user_access_level,
            )),
    );
