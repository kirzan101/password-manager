import { useEffect, useRef, useState } from "react";
import { Autocomplete, CircularProgress, TextField } from "@mui/material";
import axios from "@/Utilities/axios";

const PAGE_SIZE = 10;

const SearchUserGroup = ({
    credentialId,
    targetId,
    setTargetId,
    error,
    setError,
    disabled = false,
}) => {
    const [targets, setTargets] = useState([]);
    const [selectedTarget, setSelectedTarget] = useState(null);
    const [search, setSearch] = useState("");
    const [open, setOpen] = useState(false);
    const [page, setPage] = useState(0);
    const [hasMore, setHasMore] = useState(true);
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState("");
    const loadingRef = useRef(false);
    const requestIdRef = useRef(0);

    useEffect(() => {
        const requestId = ++requestIdRef.current;
        let active = true;

        setTargets([]);
        setPage(0);
        setHasMore(true);
        setLoadError("");
        loadingRef.current = false;
        setLoading(false);

        if (!open) {
            return () => {
                active = false;
            };
        }

        const timeout = setTimeout(async () => {
            loadingRef.current = true;
            setLoading(true);

            try {
                const response = await axios.get(
                    `/user-groups/${credentialId}/available-for-sharing`,
                    {
                        params: {
                            search: search || undefined,
                            current_page: 1,
                            per_page: PAGE_SIZE,
                        },
                    },
                );
                if (!active || requestId !== requestIdRef.current) return;
                if (!Array.isArray(response.data.data)) {
                    throw new Error("Unexpected user group search response");
                }

                setTargets(response.data.data);
                setPage(1);
                setHasMore(response.data.data.length === PAGE_SIZE);
            } catch {
                if (active && requestId === requestIdRef.current) {
                    setLoadError("Unable to load user groups.");
                }
            } finally {
                if (active && requestId === requestIdRef.current) {
                    loadingRef.current = false;
                    setLoading(false);
                }
            }
        }, 250);

        return () => {
            active = false;
            clearTimeout(timeout);
        };
    }, [open, search]);

    const loadMore = async () => {
        if (!open || loadingRef.current || !hasMore || page === 0) return;

        const requestId = requestIdRef.current;
        const nextPage = page + 1;
        loadingRef.current = true;
        setLoading(true);
        setLoadError("");

        try {
            const response = await axios.get(
                `/user-groups/${credentialId}/available-for-sharing`,
                {
                    params: {
                        search: search || undefined,
                        current_page: nextPage,
                        per_page: PAGE_SIZE,
                    },
                },
            );
            if (requestId !== requestIdRef.current) return;
            if (!Array.isArray(response.data.data)) {
                throw new Error("Unexpected user group search response");
            }

            const nextTargets = response.data.data;
            setTargets((currentTargets) => {
                const targetsById = new Map(
                    currentTargets.map((target) => [target.id, target]),
                );
                nextTargets.forEach((target) =>
                    targetsById.set(target.id, target),
                );
                return Array.from(targetsById.values());
            });
            setPage(nextPage);
            setHasMore(nextTargets.length === PAGE_SIZE);
        } catch {
            if (requestId === requestIdRef.current) {
                setLoadError("Unable to load more user groups.");
            }
        } finally {
            if (requestId === requestIdRef.current) {
                loadingRef.current = false;
                setLoading(false);
            }
        }
    };

    const selectedOption =
        targets.find((target) => String(target.id) === String(targetId)) ??
        (String(selectedTarget?.id) === String(targetId)
            ? selectedTarget
            : null);

    return (
        <Autocomplete
            fullWidth
            size="small"
            disabled={disabled}
            open={open}
            onOpen={() => setOpen(true)}
            onClose={() => setOpen(false)}
            options={targets}
            value={selectedOption}
            loading={loading}
            getOptionLabel={(option) => option.name ?? ""}
            isOptionEqualToValue={(option, value) => option.id === value.id}
            filterOptions={(options) => options}
            onInputChange={(_, value, reason) => {
                if (reason === "input" || reason === "clear") {
                    setSearch(value);
                    setSelectedTarget(null);
                    setTargetId("");
                }
            }}
            onChange={(_, target) => {
                setSelectedTarget(target);
                setTargetId(target?.id ?? "");
                setError("");
            }}
            slotProps={{
                listbox: {
                    onScroll: (event) => {
                        const listbox = event.currentTarget;
                        if (
                            listbox.scrollHeight -
                                listbox.scrollTop -
                                listbox.clientHeight <=
                            16
                        ) {
                            loadMore();
                        }
                    },
                },
            }}
            renderInput={(params) => (
                <TextField
                    {...params}
                    label="User group"
                    error={!!error || !!loadError}
                    helperText={error || loadError}
                    slotProps={{
                        ...params.slotProps,
                        input: {
                            ...params.slotProps?.input,
                            endAdornment: (
                                <>
                                    {loading && (
                                        <CircularProgress
                                            color="inherit"
                                            size={16}
                                        />
                                    )}
                                    {params.slotProps?.input?.endAdornment}
                                </>
                            ),
                        },
                    }}
                />
            )}
        />
    );
};

export default SearchUserGroup;
