import { useState } from "react";
import { Box, IconButton, Tooltip } from "@mui/material";
import EditOutlinedIcon from "@mui/icons-material/EditOutlined";
import { router } from "@inertiajs/react";
import { CModal, CButtonClose, CButtonSubmit } from "@/Components";

import FormCredential from "./Forms/FormCredential";
import {
    fieldsToProperties,
    propertiesToFields,
    validateFields,
    validateMain,
} from "../categoryDefaults";

const EditCredential = ({
    credential,
    errors = {},
    can = [],
    onSuccess,
    canManageAccess,
    environments = [],
}) => {
    const [open, setOpen] = useState(false);
    const [btnDisabled, setBtnDisabled] = useState(false);
    const [form, setForm] = useState({});
    const [fields, setFields] = useState([]);
    const [fieldErrors, setFieldErrors] = useState({});
    const [mainErrors, setMainErrors] = useState({});
    const [oldProperties, setOldProperties] = useState(null);

    const canUpdate = can.includes("update-credentials") && canManageAccess;

    const handleOpen = () => {
        if (!canUpdate) return;
        const initialForm = {
            name: credential.name ?? "",
            group: credential.group ?? "",
            username: credential.username ?? "",
            notes: credential.notes ?? "",
            category: credential.category ?? "",
            environment:
                credential.category === "network"
                    ? ""
                    : credential.environment ?? "",
        };
        const initialFields = propertiesToFields(credential.properties);
        setForm({ ...initialForm, secret: "" });
        setFields(initialFields);
        setOldProperties({
            ...initialForm,
            properties: fieldsToProperties(initialFields),
        });
        setFieldErrors({});
        setMainErrors({});
        setOpen(true);
    };

    const handleClose = () => setOpen(false);

    const handleSubmit = (event) => {
        event.preventDefault();

        const invalid = validateFields(fields);
        const invalidMain = validateMain(form);
        setFieldErrors(invalid);
        setMainErrors(invalidMain);
        if (
            Object.keys(invalid).length > 0 ||
            Object.keys(invalidMain).length > 0
        )
            return;

        router.post(
            `/credentials/${credential.id}`,
            {
                _method: "PUT",
                ...form,
                properties: fieldsToProperties(fields),
                old_properties: oldProperties,
            },
            {
                onSuccess: () => {
                    handleClose();
                    onSuccess?.();
                },
                onBefore: () => setBtnDisabled(true),
                onFinish: () => setBtnDisabled(false),
            },
        );
    };

    return (
        <>
            <Tooltip
                title={canUpdate ? "Edit" : "You can't edit this credential"}
            >
                <span>
                    <IconButton
                        size="small"
                        disabled={!canUpdate}
                        onClick={handleOpen}
                    >
                        <EditOutlinedIcon fontSize="small" />
                    </IconButton>
                </span>
            </Tooltip>

            <CModal
                title={`Editing ${credential.name}`}
                titleIcon="EditIcon"
                width={600}
                open={open}
                onClose={handleClose}
            >
                <form
                    onSubmit={handleSubmit}
                    style={{ height: "100%", minHeight: 0, display: "flex", flexDirection: "column" }}
                >
                    <Box
                        sx={{
                            minHeight: 0,
                            flex: 1,
                            overflowY: "auto",
                            pr: 0.5,
                        }}
                    >
                        <FormCredential
                            form={form}
                            setForm={setForm}
                            fields={fields}
                            setFields={setFields}
                            fieldErrors={fieldErrors}
                            errors={{ ...errors, ...mainErrors }}
                            environments={environments}
                            secretPlaceholder="Leave blank to keep current secret"
                        />
                    </Box>
                    <Box
                        sx={{
                            display: "flex",
                            justifyContent: "flex-end",
                            mt: 2,
                            pt: 1,
                            flexShrink: 0,
                            bgcolor: "background.paper",
                        }}
                    >
                        <CButtonClose onClick={handleClose} />
                        <CButtonSubmit
                            sx={{ ml: 1, mr: 0 }}
                            loading={btnDisabled}
                        />
                    </Box>
                </form>
            </CModal>
        </>
    );
};

export default EditCredential;
