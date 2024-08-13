import { usePage } from "@inertiajs/react";
import React from "react";
import { Anchor, Card, Text } from "@mantine/core";

const ShowComments = () => {
    const { post } = usePage().props;

    if (!post) {
        return <div>Error loading data</div>;
    }

    return (
        <div className="py-12">
            <div className="max-w-7xl mx-auto">
                <Card withBorder shadow="sm" radius="md" padding="lg">
                    <Card.Section withBorder py="md" px="lg">
                        <Text fw={600} size="lg">
                            Post Details
                        </Text>
                        <Text mt="sm">{post.message}</Text>
                        <Text size="sm" color="dimmed">
                            {new Date(post.created_at).toLocaleString()}
                        </Text>
                    </Card.Section>

                    <Card.Section withBorder py="md" px="lg">
                        <Text fw={600}>Comments</Text>
                    </Card.Section>
                    <Card.Section inheritPadding mt="sm" pb="md">
                        {post.comments && post.comments.length > 0 ? (
                            <div>
                                <div className="grid grid-cols-3 gap-4 font-bold">
                                    <div>User</div>
                                    <div>Comment</div>
                                    <div>Date</div>
                                </div>
                                {post.comments.map((comment) => (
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
                                                    comment.facebook_created_at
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
            </div>
        </div>
    );
};

export default ShowComments;
