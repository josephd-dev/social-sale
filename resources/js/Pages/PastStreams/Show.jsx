import { usePage } from "@inertiajs/react";
import React, { useState } from "react";
import "@mantine/core/styles.css";
import {
    Anchor,
    Badge,
    Card,
    Group,
    Table,
    Text,
    Collapse,
    Button,
    Drawer,
} from "@mantine/core";

const Show = () => {
    const { props } = usePage();
    const pastStreams = props["past-streams"];
    const [opened, setOpened] = useState(null);
    const [drawerOpened, setDrawerOpened] = useState(false);
    const [selectedComments, setSelectedComments] = useState([]);

    const toggleCollapse = (id) => {
        setOpened(opened === id ? null : id);
    };

    const openDrawer = (comments) => {
        setSelectedComments(comments);
        setDrawerOpened(true);
    };

    const rows = pastStreams.map((stream) => (
        <React.Fragment key={stream.id}>
            <Table.Tr>
                <Table.Td>
                    <Text fw={500}>{stream.id}</Text>
                </Table.Td>
                <Table.Td>{stream.message}</Table.Td>
                <Table.Td>{stream.post_type}</Table.Td>
                <Table.Td>
                    {stream.status === "live" ? (
                        <Badge color="green">Live</Badge>
                    ) : (
                        <Badge color="red">Offline</Badge>
                    )}
                </Table.Td>
                <Table.Td>
                    <Button
                        onClick={() => toggleCollapse(stream.id)}
                        variant="light"
                    >
                        {opened === stream.id
                            ? "Hide Comments"
                            : "Show Comments"}
                    </Button>
                    <Button
                        onClick={() => openDrawer(stream.comments)}
                        variant="outline"
                        color="blue"
                        className="ml-2"
                    >
                        View Comments
                    </Button>
                </Table.Td>
                <Table.Td>
                    {new Date(stream.created_at).toLocaleString()}
                </Table.Td>
            </Table.Tr>
            <Table.Tr>
                <Table.Td colSpan={6}>
                    <Collapse in={opened === stream.id}>
                        <Card withBorder shadow="sm" radius="md">
                            <Card.Section withBorder py="md" px="lg">
                                <Text fw={600}>Comments</Text>
                            </Card.Section>
                            <Card.Section inheritPadding mt="sm" pb="md">
                                {stream.comments &&
                                stream.comments.length > 0 ? (
                                    <div>
                                        <div className="grid grid-cols-3 gap-4 font-bold">
                                            <div>User</div>
                                            <div>Comment</div>
                                            <div>Date</div>
                                        </div>
                                        {stream.comments.map((comment) => (
                                            <div
                                                key={comment.id}
                                                className="grid grid-cols-3 gap-4 border-t pt-2"
                                            >
                                                <Text>{comment.commenter}</Text>
                                                <Text>{comment.message}</Text>
                                                <div>
                                                    <Anchor
                                                        href={comment.post_link}
                                                        target="_blank"
                                                    >
                                                        View Post
                                                    </Anchor>
                                                    <br />
                                                    <Text
                                                        size="sm"
                                                        color="dimmed"
                                                    >
                                                        {new Date(
                                                            comment.created_at
                                                        ).toLocaleString()}
                                                    </Text>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <Text size="sm" color="dimmed">
                                        No comments available
                                    </Text>
                                )}
                            </Card.Section>
                        </Card>
                    </Collapse>
                </Table.Td>
            </Table.Tr>
        </React.Fragment>
    ));

    return (
        <div className="py-12">
            <div className="max-w-7xl mx-auto">
                <Card withBorder shadow="sm" radius="md">
                    <Card.Section withBorder py="md" px="lg">
                        <Group justify="space-between">
                            <Text fw={600}>Past Live Streams</Text>
                        </Group>
                    </Card.Section>
                    <Card.Section
                        inheritPadding
                        mt="sm"
                        pb="md"
                        className="overflow-x-auto"
                    >
                        {pastStreams.length > 0 ? (
                            <Table striped highlightOnHover>
                                <Table.Thead>
                                    <Table.Tr>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                ID
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                Message
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                Post Type
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                Status
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                Actions
                                            </p>
                                        </Table.Th>
                                        <Table.Th>
                                            <p className="font-bolder uppercase">
                                                Date
                                            </p>
                                        </Table.Th>
                                    </Table.Tr>
                                </Table.Thead>
                                <Table.Tbody>{rows}</Table.Tbody>
                            </Table>
                        ) : (
                            <Text
                                size="lg"
                                align="center"
                                mt="xl"
                                color="dimmed"
                            >
                                No past streams are currently available.
                            </Text>
                        )}
                    </Card.Section>
                </Card>
            </div>

            {/* Drawer for comments */}
            <Drawer
                opened={drawerOpened}
                onClose={() => setDrawerOpened(false)}
                position="right"
                title="Comments"
                padding="md"
                size="lg"
            >
                {selectedComments.length > 0 ? (
                    <div>
                        <div className="grid grid-cols-3 gap-4 font-bold">
                            <div>User</div>
                            <div>Comment</div>
                            <div>Date</div>
                        </div>
                        {selectedComments.map((comment) => (
                            <div
                                key={comment.id}
                                className="grid grid-cols-3 gap-4 border-t pt-2"
                            >
                                <Text>{comment.commenter}</Text>
                                <Text>{comment.message}</Text>
                                <div>
                                    <Anchor
                                        href={comment.post_link}
                                        target="_blank"
                                    >
                                        View Post
                                    </Anchor>
                                    <br />
                                    <Text size="sm" color="dimmed">
                                        {new Date(
                                            comment.created_at
                                        ).toLocaleString()}
                                    </Text>
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <Text size="sm" color="dimmed">
                        No comments available
                    </Text>
                )}
            </Drawer>
        </div>
    );
};

export default Show;
