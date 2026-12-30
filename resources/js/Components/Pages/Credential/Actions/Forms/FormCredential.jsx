import {
    CTextField,
    CFormGrid,
    CFormRow,
    CSelect,
    CPasswordField,
} from "@/Components";
import FormProperties from "./FormProperties";

const FormCredential = ({
    form,
    setForm,
    fields,
    setFields,
    fieldErrors,
    errors = {},
    isReadonly = false,
    secretPlaceholder,
    showSecret = true,
    environments = [],
}) => {
    const handleChange = (field) => (e) => {
        setForm((prev) => ({
            ...prev,
            [field]: e.target.value,
        }));
    };

    return (
        <CFormRow>
            <CFormGrid size={{ xs: 12 }}>
                <CTextField
                    label="Name"
                    id="name"
                    name="name"
                    value={form.name}
                    onChange={handleChange("name")}
                    error={!!errors.name}
                    helperText={errors.name}
                    isReadonly={isReadonly}
                    maxLength={50}
                />
            </CFormGrid>
            <CFormGrid size={{ xs: 12 }}>
                <CTextField
                    label="Group (optional)"
                    id="group"
                    name="group"
                    value={form.group ?? ""}
                    onChange={handleChange("group")}
                    error={!!errors.group}
                    helperText={errors.group}
                    isReadonly={isReadonly}
                    maxLength={50}
                />
            </CFormGrid>
            {form.category !== "network" && (
                <CFormGrid size={{ xs: 12 }}>
                    <CSelect
                        label="Environment"
                        value={form.environment ?? ""}
                        onChange={handleChange("environment")}
                        options={environments.map((environment) => ({
                            value: environment,
                            label: environment,
                        }))}
                        error={errors.environment}
                        isReadonly={isReadonly}
                    />
                </CFormGrid>
            )}
            <CFormGrid size={{ xs: 12 }}>
                <CTextField
                    label="Username"
                    id="username"
                    name="username"
                    value={form.username}
                    onChange={handleChange("username")}
                    error={!!errors.username}
                    helperText={errors.username}
                    isReadonly={isReadonly}
                    maxLength={50}
                />
            </CFormGrid>
            {showSecret && (
                <CFormGrid size={{ xs: 12 }}>
                    <CPasswordField
                        label="Secret"
                        placeholder={secretPlaceholder}
                        id="secret"
                        name="secret"
                        value={form.secret ?? ""}
                        onChange={handleChange("secret")}
                        error={!!errors.secret}
                        helperText={errors.secret}
                        isReadonly={isReadonly}
                    />
                </CFormGrid>
            )}

            {form.category && (
                <CFormGrid size={{ xs: 12 }}>
                    <FormProperties
                        fields={fields}
                        setFields={setFields}
                        fieldErrors={fieldErrors}
                        errors={errors}
                    />
                </CFormGrid>
            )}

            <CFormGrid size={{ xs: 12 }}>
                <CTextField
                    label="Notes"
                    id="notes"
                    name="notes"
                    value={form.notes}
                    onChange={handleChange("notes")}
                    error={!!errors.notes}
                    helperText={errors.notes}
                    isReadonly={isReadonly}
                    maxLength={250}
                    multiline
                    minRows={3}
                />
            </CFormGrid>
        </CFormRow>
    );
};

export default FormCredential;
