import { escape } from 'lodash';
import { HtmlElementCreator } from './createHtmlElement';
import { CommentResponse } from './types';
import { DOMService } from './dom.service';

export class CommentUI {
  private htmlElementCreator = new HtmlElementCreator();

  constructor(private domService: DOMService) {}

  public clearEditor(): void {
    const editor = this.domService.getElement('textEditor');
    if (editor) {
      editor.innerHTML = '<div><br /></div>';
    }
  }

  public createCommentHtml(comment: CommentResponse): string {
    const level = Math.min(Math.max(Number(comment.level) || 0, 0), 5);
    const id = comment.id ? ` id='comment-${escape(String(comment.id))}'` : '';
    const username = escape(String(comment.username));
    const avatar = String(comment.avatar ?? '');
    const face = avatar && !avatar.includes('user.svg')
      ? `<span class='rd-ava'><img src='${escape(avatar)}' alt='${username}' /></span>`
      : `<span class='rd-ava'>${escape(username.slice(0, 2).toUpperCase())}</span>`;
    const body = /</.test(comment.message) ? comment.message : `<p>${escape(String(comment.message))}</p>`;
    return `
      <article${id} class='comment-item rd-comment level-${level}' data-level='${level}' style='--comment-level: ${level}'>
        <header class='rd-comment__head'>
          <a href='${escape(String(comment.url))}' class='rd-comment__author'>
            ${face}
            <span class='rd-comment__author-text'><strong>${username}</strong><span>@${username}</span></span>
          </a>
          <time class='rd-comment__time'>${escape(String(comment.created_at))}</time>
        </header>
        <div class='rd-comment__body'>
          ${body}
        </div>
      </article>
    `;
  }

  public insertComment(html: string, targetElement: Element | null = null): void {
    const commentElement = this.htmlElementCreator.createFromString(html);
    const commentsWrapper = this.domService.getElement('commentsWrapper');

    if (!commentElement) return;

    if (targetElement) {
      targetElement.insertAdjacentElement('afterend', commentElement as Element);
    } else if (commentsWrapper) {
      commentsWrapper.querySelector('.empty-comments')?.remove();
      commentsWrapper.append(commentElement);
    }
  }

  public scrollToCommentElement(): void {
    const addCommentElement = this.domService.getElement('addCommentElement');
    if (addCommentElement) {
        window.scrollTo({
            top: addCommentElement.offsetTop,
            behavior: 'smooth' as ScrollBehavior
        } as ScrollToOptions);
    }
  }
}
