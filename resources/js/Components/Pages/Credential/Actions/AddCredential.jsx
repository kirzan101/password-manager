import {
    CModal,
    CButtonAdd,
    CButtonClose,
    CButtonSubmit,
    CFormRow,
    CFormGrid,
    CSelect,
} from "@/Components";
import { useState } from "react";

import FormCredential from "./Forms/FormCredential";
import { Box, ToggleButton, ToggleButtonGroup } from "@mui/material";
import { CATEGORY_ICONS } from "../categoryIcons";
import {
    defaultFields,
    fieldsToProperties,
    validateFields,
    validateMain,
} from "../categoryDefaults";
import { router } from "@inertiajs/react";

const AddCredential = ({ flash, errors, can, sx, onSuccess, categories, environments }) => {
    const [open, setOpen] = useState(false);
    const [btnDisabled, setBtnDisabled] = useState(false);

    const [fields, setFields] = useState([]);
    const [fieldErrors, setFieldErrors] = useState({});
    const [mainErrors, setMainErrors] = useState({});
    const [form, setForm] = useState({
        name: "",
        group: "",
        username: "",
        secret: "",
        notes: "",
        category: "",
        environment: "",
        properties: {},
    });

    // reset form value to initial state
    const handleResetForm = () => {
        setForm({
            name: "",
            group: "",
            username: "",
            secret: "",
            notes: "",
            category: "",
            environment: "",
            properties: {},
        });
        setFields([]);
        setFieldErrors({});
        setMainErrors({});
    };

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

        // submission here
        router.post(
            "/credentials",
            { ...form, properties: fieldsToProperties(fields) },
            {
                forceFormData: true,
                onSuccess: ({ props }) => {
                    setOpen(false);

                    // reset form value
                    handleResetForm();

                    // call onSuccess callback if provided
                    onSuccess?.();
                },
                onError: () => {
                    // emits("notification", "Some fields has an error.", "error");
                    // add snackbar here
                },
                onBefore: () => {
                    setBtnDisabled(true);
                },
                onFinish: () => {
                    setBtnDisabled(false);
                },
            },
        );
    };

    const canCreate = can.includes("create-credentials");

    const handleCategoryChange = (category) => {
        if (!category) return;

        setForm((prev) => ({
            ...prev,
            category,
            environment: category === "network" ? "" : prev.environment,
        }));
        setMainErrors((prev) => ({ ...prev, category: undefined }));
        setFields(defaultFields(category));
        setFieldErrors({});
    };

    return (
        <>
            {canCreate && <CButtonAdd sx={sx} onClick={() => setOpen(true)} />}

            <CModal
                title="Add Credential"
                titleIcon="AddIcon"
                width={600}
                open={open}
                onClose={() => setOpen(false)}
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
                        <CFormRow sx={{ mb: 2 }}>
                        <CFormGrid size={{ xs: 12 }}>
                            <ToggleButtonGroup
                                exclusive
                                fullWidth
                                size="small"
                                color="primaryAlt1"
                                value={form.category || null}
                                onChange={(_, value) =>
                                    handleCategoryChange(value)
                                }
                                sx={{ flexWrap: "wrap", gap: 1 }}
                            >
                                {categories.map((cat) => {
                                    const Icon = CATEGORY_ICONS[cat];
                                    return (
                                        <ToggleButton
                                            key={cat}
                                            value={cat}
                                            sx={{
                                                flex: "1 1 30%",
                                                flexDirection: "column",
                                                textTransform: "capitalize",
                                                borderRadius: 2,
                                                border: "1px solid",
                                                borderColor: "divider",
                                            }}
                                        >
                                            {Icon && <Icon />}
                                            {cat}
                                        </ToggleButton>
                                    );
                                })}
                            </ToggleButtonGroup>
                            {(mainErrors.category ||
                                (errors.category && !form.category)) && (
                                <Box sx={{ color: "error.main", fontSize: 12 }}>
                                    {mainErrors.category || errors.category}
                                </Box>
                            )}
                        </CFormGrid>
                        </CFormRow>

                        <FormCredential
                            form={form}
                            setForm={setForm}
                            fields={fields}
                            setFields={setFields}
                            fieldErrors={fieldErrors}
                            errors={{ ...errors, ...mainErrors }}
                            isReadonly={false}
                            categories={categories}
                            environments={environments}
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
                        <CButtonClose onClick={() => setOpen(false)} />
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

export default AddCredential;
