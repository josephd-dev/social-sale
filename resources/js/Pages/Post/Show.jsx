import { usePage } from "@inertiajs/react";
import React, { useState, useEffect, useRef } from "react";
import axios from "axios";
import {
    Anchor,
    Card,
    Group,
    Text,
    TextInput,
    Pagination,
    ActionIcon,
    Table,
    Badge,
    Box,
} from "@mantine/core";
import { IconSearch, IconX } from "@tabler/icons-react";

const ShowComments = () => {
    const { post } = usePage().props;
    const { comments: initialComments } = usePage().props;
    const [searchQuery, setSearchQuery] = useState("");
    const [comments, setComments] = useState(initialComments);
    const [loading, setLoading] = useState(false);
    const [page, setPage] = useState(1);
    const abortControllerRef = useRef(null);
    const [isSearch, setIsSearch] = useState(false);

    useEffect(() => {
        setComments(initialComments);
        const searchParams = new URLSearchParams(window.location.search);
        const query = searchParams.get("search") || "";
        setSearchQuery(query);
    }, [initialComments]);

    useEffect(() => {
        const abortController = new AbortController();
        abortControllerRef.current = abortController;

        const fetchComments = async () => {
            setLoading(true);
            try {
                if (searchQuery) {
                    setIsSearch(true);
                    const response = await axios.get(
                        `/search-comments/${post.id}?page=${page}`,
                        {
                            params: {
                                search: searchQuery,
                            },
                            signal: abortController.signal,
                        }
                    );
                    setComments(response.data.comments);

                    const newUrl = new URL(window.location.href);
                    newUrl.searchParams.set("search", searchQuery);
                    window.history.replaceState(null, "", newUrl);
                } else {
                    setIsSearch(false);
                    setComments(initialComments);

                    const newUrl = new URL(window.location.href);
                    newUrl.searchParams.delete("search");
                    window.history.replaceState(null, "", newUrl);
                }
            } catch (error) {
                if (error.name !== "CanceledError") {
                    console.error("Error fetching comments:", error);
                }
            } finally {
                setLoading(false);
            }
        };

        fetchComments();

        return () => abortController.abort();
    }, [searchQuery, page, post.id, initialComments]);

    if (!post) {
        return <div>Error loading data</div>;
    }

    const rows =
        comments.data.length > 0 &&
        comments.data.map((element) => (
            <Table.Tr key={element.id}>
                <Table.Td className="whitespace-nowrap">
                    <Box maw={150}>
                        <Text fw={500} truncate="end">
                            {element.commenter}
                        </Text>
                    </Box>
                </Table.Td>
                <Table.Td className="whitespace-nowrap">
                    <Box maw={384} miw={150}>
                        <Text truncate="end">{element.message}</Text>
                    </Box>
                </Table.Td>
                <Table.Td className="whitespace-nowrap">
                    <Anchor href={element.post_link} target="_blank">
                        Related post
                    </Anchor>
                </Table.Td>
                <Table.Td className="whitespace-nowrap">
                    {element?.private_message ? (
                        <Badge color="green">Message Sent</Badge>
                    ) : (
                        <Badge color="gray">No Tag Found</Badge>
                    )}
                </Table.Td>
                <Table.Td className="whitespace-nowrap">
                    {new Date(
                        element.facebook_created_at || element.created_at
                    ).toLocaleString()}
                </Table.Td>
            </Table.Tr>
        ));

    return (
        <div className="py-12 px-2 md:px-5">
            <div className="max-w-7xl mx-auto">
                <Card withBorder shadow="sm" radius="md" padding="lg">
                    <Card.Section withBorder py="md" px="lg">
                        <Text fw={600} size="lg">
                            Post Details
                        </Text>
                        <Text mt="sm" size="lg" fw={500}>
                            {post.message}
                        </Text>
                        <Text size="sm" color="dimmed">
                            {new Date(post.created_at).toLocaleString()}
                        </Text>
                    </Card.Section>

                    <Card.Section withBorder py="md" px="lg">
                        <div className="flex justify-between items-center">
                            <Text fw={600}>Comments</Text>
                            <div className="flex items-center gap-2">
                                <TextInput
                                    placeholder="Search comments..."
                                    value={searchQuery}
                                    onChange={(e) =>
                                        setSearchQuery(e.target.value)
                                    }
                                    rightSection={
                                        loading && (
                                            <ActionIcon
                                                size="lg"
                                                loading={loading}
                                                variant="transparent"
                                            >
                                                <IconSearch stroke={2} />
                                            </ActionIcon>
                                        )
                                    }
                                    leftSection={
                                        searchQuery && (
                                            <ActionIcon
                                                size="xs"
                                                variant="transparent"
                                                color="gray"
                                                onClick={() =>
                                                    setSearchQuery("")
                                                }
                                            >
                                                <IconX stroke={1} />
                                            </ActionIcon>
                                        )
                                    }
                                />
                            </div>
                        </div>
                    </Card.Section>

                    <Card.Section inheritPadding mt="sm" pb="md">
                        {comments && comments.data.length > 0 ? (
                            <Table striped highlightOnHover>
                                <Table.Thead>
                                    <Table.Tr>
                                        <Table.Th>
                                            <p className="font-bolder uppercase whitespace-nowrap">
                                                User
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase whitespace-nowrap">
                                                Comment
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase whitespace-nowrap">
                                                Post
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase whitespace-nowrap">
                                                Status
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase whitespace-nowrap">
                                                Date
                                            </p>
                                        </Table.Th>
                                    </Table.Tr>
                                </Table.Thead>
                                <Table.Tbody>{rows}</Table.Tbody>
                            </Table>
                        ) : (
                            <Text size="sm" color="dimmed">
                                No comments available
                            </Text>
                        )}
                    </Card.Section>

                    {comments && comments.data.length > 0 && (
                        <div className="flex justify-center">
                            <Pagination
                                total={comments.last_page}
                                value={comments.current_page}
                                onChange={(p) => setPage(p)}
                                getItemProps={(page) => ({
                                    component: "a",
                                    href: !isSearch
                                        ? `/show-post/comment/${post.id}?page=${page}`
                                        : undefined,
                                })}
                            >
                                <Group gap={7} mt="xl">
                                    <Pagination.First
                                        component="a"
                                        href={
                                            !isSearch
                                                ? `${comments.first_page_url}`
                                                : undefined
                                        }
                                    />
                                    <Pagination.Previous
                                        component="a"
                                        href={
                                            !isSearch
                                                ? `${comments.prev_page_url}`
                                                : undefined
                                        }
                                    />
                                    <Pagination.Items />
                                    <Pagination.Next
                                        component="a"
                                        href={
                                            !isSearch
                                                ? `${comments.next_page_url}`
                                                : undefined
                                        }
                                    />
                                    <Pagination.Last
                                        component="a"
                                        href={
                                            !isSearch
                                                ? `${comments.last_page_url}`
                                                : undefined
                                        }
                                    />
                                </Group>
                            </Pagination>
                        </div>
                    )}
                </Card>
            </div>
        </div>
    );
};

export default ShowComments;
