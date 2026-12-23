<?php
/**
 * WPComments WPMind AI moderation and reply drafting bridge (WP 6.x + WP 7.0+ AI Client).
 *
 * @package WPComments
 * @since   2.0.1
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

class WPComments_WPMind
{
    /**
     * Whether WPMind AI moderation and reply drafting is enabled and runtime-ready.
     *
     * @return bool
     */
    public static function is_ready(): bool
    {
        if (empty(get_option('wpcomments_ai_moderation', 0))) {
            return false;
        }
        if (class_exists('Wenpai_Admin_UI', false) && method_exists('Wenpai_Admin_UI', 'is_required_plugin_active')) {
            if (!\Wenpai_Admin_UI::is_required_plugin_active('wpmind')) {
                return false;
            }
        }
        if (function_exists('wpmind_is_available')) {
            return (bool) wpmind_is_available();
        }
        return function_exists('wpmind_moderate')
            || function_exists('wpmind_chat')
            || function_exists('wp_ai_client_prompt');
    }

    /**
     * Review a comment via WPMind `wpmind_moderate()` (or WP 7.0+ fallback) when enabled.
     *
     * @param string               $comment_text Raw comment body.
     * @param array<string, mixed> $context      Optional moderation context.
     * @return mixed Moderation result or null when disabled/unavailable.
     */
    public static function moderate_comment(string $comment_text, array $context = array())
    {
        if (!self::is_ready() || '' === trim($comment_text)) {
            return null;
        }
        if (function_exists('wpmind_moderate')) {
            return wpmind_moderate($comment_text, $context);
        }
        if (function_exists('wpmind_chat')) {
            return wpmind_chat(
                array(
                    array('role' => 'system', 'content' => '判断以下评论是否为垃圾广告或恶意灌水，仅返回 JSON：{"spam":true|false,"reason":"..."}'),
                    array('role' => 'user', 'content' => $comment_text),
                ),
                array('context' => 'wpcomments_moderation')
            );
        }
        if (function_exists('wp_ai_client_prompt')) {
            return wp_ai_client_prompt('判断以下评论是否为垃圾评论并简要说明原因：' . $comment_text);
        }
        return null;
    }

    /**
     * Draft a reply suggestion via WPMind `wpmind_chat()` (or WP 7.0+ fallback) when enabled.
     *
     * @param string $comment_text User comment body.
     * @param string $tone         Optional tone hint.
     * @return mixed Draft reply response or null when disabled/unavailable.
     */
    public static function draft_reply(string $comment_text, string $tone = '友善简洁')
    {
        if (!self::is_ready() || '' === trim($comment_text)) {
            return null;
        }
        $prompt = sprintf('请以%s语气，为以下站点访客评论起草一条简洁礼貌的管理员回复草稿：%s', $tone, $comment_text);
        if (function_exists('wpmind_chat')) {
            return wpmind_chat(
                array(
                    array('role' => 'user', 'content' => $prompt),
                ),
                array('context' => 'wpcomments_reply_draft')
            );
        }
        if (function_exists('wp_ai_client_prompt')) {
            return wp_ai_client_prompt($prompt);
        }
        return null;
    }
}
