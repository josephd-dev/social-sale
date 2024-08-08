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
    const currentLiveStreams = props.current_live_streams;
    console.log(currentLiveStreams);
    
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

    const rows = currentLiveStreams.map((stream) => (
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
                <Table.Td colSpan={12}>
                    <Collapse in={opened === stream.id}>
                        <Card withBorder shadow="sm" radius="md">
                            <Card.Section withBorder py="md" px="lg">
                                <Text fw={600}>Comments</Text>
                            </Card.Section>
                            <Card.Section inheritPadding mt="sm" pb="md">
                                {stream.comments &&
                                stream.comments.length > 0 ? (
                                    <div>
                                        <div className="flex">
                                            <Text fw={600} style={{ flex: 1 }}>
                                                Username
                                            </Text>
                                            <Text fw={600} style={{ flex: 2 }}>
                                                Comment
                                            </Text>
                                            <Text fw={600} style={{ flex: 1 }}>
                                                Date
                                            </Text>
                                            <Text fw={600} style={{ flex: 1 }}>
                                                Post Link
                                            </Text>
                                        </div>
                                        {stream.comments.map((comment) => (
                                            <div
                                                key={comment.id}
                                                className="flex mt-2"
                                            >
                                                <Text style={{ flex: 1 }}>
                                                    {comment.commenter}
                                                </Text>
                                                <Text style={{ flex: 2 }}>
                                                    {comment.message}
                                                </Text>
                                                <Text
                                                    size="sm"
                                                    color="dimmed"
                                                    style={{ flex: 1 }}
                                                >
                                                    {new Date(
                                                        comment.created_at
                                                    ).toLocaleString()}
                                                </Text>
                                                <Anchor
                                                    href={comment.post_link}
                                                    target="_blank"
                                                    style={{ flex: 1 }}
                                                >
                                                    View Post
                                                </Anchor>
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
                            <Text fw={600}>Current Live Streams</Text>
                            {currentLiveStreams.length > 0 && (
                                <Badge
                                    className="animate-pulse"
                                    color="#15cf4a"
                                >
                                    <span>Live</span>
                                </Badge>
                            )}
                        </Group>
                    </Card.Section>
                    <Card.Section
                        inheritPadding
                        mt="sm"
                        pb="md"
                        className="overflow-x-auto"
                    >
                        {currentLiveStreams.length > 0 ? (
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
                                No live streams are currently available.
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
                        <div className="flex">
                            <Text fw={600} style={{ flex: 1 }}>
                                Username
                            </Text>
                            <Text fw={600} style={{ flex: 2 }}>
                                Comment
                            </Text>
                            <Text fw={600} style={{ flex: 1 }}>
                                Date
                            </Text>
                            <Text fw={600} style={{ flex: 1 }}>
                                Post Link
                            </Text>
                        </div>
                        {selectedComments.map((comment) => (
                            <div key={comment.id} className="flex mt-2">
                                <Text style={{ flex: 1 }}>
                                    {comment.commenter}
                                </Text>
                                <Text style={{ flex: 2 }}>
                                    {comment.message}
                                </Text>
                                <Text
                                    size="sm"
                                    color="dimmed"
                                    style={{ flex: 1 }}
                                >
                                    {new Date(
                                        comment.created_at
                                    ).toLocaleString()}
                                </Text>
                                <Anchor
                                    href={comment.post_link}
                                    target="_blank"
                                    style={{ flex: 1 }}
                                >
                                    View Post
                                </Anchor>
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
