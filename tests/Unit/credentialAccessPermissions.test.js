import { strict as assert } from "node:assert";
import { test } from "node:test";
import {
    canManageCredentialAccess,
    isCredentialOwner,
} from "../../resources/js/Components/Pages/Credential/Share/accessPermissions.js";

test("admins and owners can manage access without module permission", () => {
    const credential = { owner_profile_id: 7, current_user_access_level: "viewer" };
    assert.equal(canManageCredentialAccess(credential, { isAdmin: true }), true);
    assert.equal(canManageCredentialAccess(credential, { profile_id: "7" }), true);
});

test("editors and moderators need update permission; viewers cannot manage", () => {
    for (const level of ["viewer", "editor", "moderator", null]) {
        const credential = { owner_profile_id: 7, current_user_access_level: level };
        assert.equal(
            canManageCredentialAccess(credential, { profile_id: 8 }, ["update-credentials"]),
            level === "editor" || level === "moderator",
        );
        assert.equal(canManageCredentialAccess(credential, { profile_id: 8 }), false);
    }
});

test("missing profile and owner IDs do not imply ownership", () => {
    assert.equal(isCredentialOwner({}, {}), false);
    assert.equal(canManageCredentialAccess({}, {}, ["update-credentials"]), false);
    assert.equal(canManageCredentialAccess({}, {}, null), false);
});
