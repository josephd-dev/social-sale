import { usePage } from "@inertiajs/react";
import React from "react";
import { Anchor, Card, Pagination, Text } from "@mantine/core";

const ShowComments = () => {
    const { post } = usePage().props;
    console.log("🚀 ~ ShowComments ~ post:", post);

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
                                {post?.comments?.data.map((comment) => (
                                    <div
                                        key={comment?.id}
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
                    {post.comments && post?.comments?.data.length > 0 && (
                        <div className="flex justify-center">
                            <Pagination.Root
                                total={post?.comments?.last_page}
                                value={post?.comments?.current_page}
                                getItemProps={(page) => ({
                                    component: "a",
                                    href: `/show-post/comment/${post?.comments?.id}?page=${page}`,
                                })}
                            >
                                <Group gap={7} mt="xl">
                                    <Pagination.First
                                        component="a"
                                        href={post?.comments?.first_page_url}
                                    />
                                    <Pagination.Previous
                                        component="a"
                                        href={post?.comments?.prev_page_url}
                                    />
                                    <Pagination.Items />
                                    <Pagination.Next
                                        component="a"
                                        href={post?.comments?.next_page_url}
                                    />
                                    <Pagination.Last
                                        component="a"
                                        href={post?.comments?.last_page_url}
                                    />
                                </Group>
                            </Pagination.Root>
                        </div>
                    )}
                </Card>
            </div>
        </div>
    );
};

export default ShowComments;
