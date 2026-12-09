<?php

namespace Rhymix\Modules\Member_Only\Controllers;

use Rhymix\Framework\Session;
use Rhymix\Modules\Member_Only\Models\Approval;
use Rhymix\Modules\Member_Only\Models\Config;
use Rhymix\Modules\Member_Only\Models\Filter;

/**
 * MemberOnly event handlers (triggers).
 *
 * 설정한 게시판에서 확장변수(설정한 식별자)에 Y 가 포함된 게시글을
 * 허용되지 않은 방문자에게 숨깁니다. 또한 열람 레벨 확장변수(기본 read_level_rh)가
 * 방문자 레벨보다 높은 게시글도 숨깁니다.
 * 게시글 승인(post_approval 통합): 대상 회원그룹의 새 글을 비밀글/비공개로 저장하고 상태 변경을 막습니다.
 */
class EventHandlers extends Base {

  /**
   * moduleObject.proc (before) - 허용되지 않은 방문자의 회원 전용 글 열람을 차단한다.
   *
   * @param \ModuleObject $obj
   * @return \BaseObject|void
   */
  public function beforeProc($obj) {
    if (!in_array($obj->act, ['dispBoardContent', 'getBoardCommentPage'], true)) {
      return;
    }

    $config = Config::getConfig();
    $documentSrl = (int)\Context::get('document_srl');
    if (!$documentSrl || Session::isAdmin()) {
      return;
    }

    $oDocument = \DocumentModel::getDocument($documentSrl);
    if (!$oDocument->isExists()) {
      return;
    }

    $reason = Filter::getRestriction($oDocument, $config);
    if (!$reason) {
      return;
    }

    // 열람 레벨이 부족한 글: 비로그인은 로그인 화면으로, 로그인 회원은 안내 메시지를 보여준다.
    if ($reason === 'level') {
      if (!Session::isMember() && $obj->act === 'dispBoardContent') {
        $obj->setRedirectUrl(getNotEncodedUrl('mid', $obj->mid, 'act', 'dispMemberLoginForm', 'referer_url', getNotEncodedFullUrl('', 'mid', $obj->mid, 'document_srl', $documentSrl)));
      }
      return new \BaseObject(-1, Session::isMember() ? '열람 레벨이 부족하여 이 글을 볼 수 없습니다.' : 'msg_not_logged');
    }

    // 회원 전용 글
    $usePassword = Filter::usePassword($config);
    if ($usePassword && $obj->act === 'dispBoardContent') {
      // 로그인 또는 비밀번호: 비밀번호 입력 화면으로 보낸다. (그 화면에서 로그인도 선택할 수 있다)
      $obj->setRedirectUrl(getNotEncodedUrl('', 'module', 'member_only', 'act', 'dispMember_onlyPassword', 'mo_mid', $obj->mid, 'mo_srl', $documentSrl));
    } elseif (!$usePassword && !Session::isMember() && $obj->act === 'dispBoardContent') {
      // 비로그인은 정식 로그인 화면으로 보내고, 로그인 후 이 글로 돌아오게 한다.
      $obj->setRedirectUrl(getNotEncodedUrl('mid', $obj->mid, 'act', 'dispMemberLoginForm', 'referer_url', getNotEncodedFullUrl('', 'mid', $obj->mid, 'document_srl', $documentSrl)));
    }
    if ($usePassword) {
      return new \BaseObject(-1, '회원 전용 글입니다. 로그인하거나 비밀번호를 입력해 주세요.');
    }
    return new \BaseObject(-1, Session::isMember() ? 'msg_not_permitted' : 'msg_not_logged');
  }

  /**
   * document.getDocumentList / getNoticeList (after) - 허용되지 않은 방문자에게 제목과 내용을 가리거나, 제목(썸네일)만 보여주거나, 목록에서 뺀다. (설정: list_mode)
   *
   * @param \BaseObject $output
   * @return void
   */
  public function afterGetDocumentList($output) {
    $config = Config::getConfig();
    if (empty($output->data)) {
      return;
    }

    $isAdmin = Session::isAdmin();
    foreach ($output->data as $key => $oDocument) {
      if (!($oDocument instanceof \DocumentItem)) {
        continue;
      }
      // 승인 대기(비공개) 글: 승인 권한자 목록에서 제목 앞에 표시한다. (메모리상 값, DB 변경 없음)
      if ($oDocument->get('status') === 'PRIVATE' && !str_starts_with($oDocument->get('title'), '[승인 대기] ') && Approval::isApprover($oDocument->get('module_srl'), $config)) {
        $oDocument->add('title', '[승인 대기] ' . $oDocument->get('title'));
      }
      if ($isAdmin) {
        continue;
      }
      $reason = Filter::getRestriction($oDocument, $config);
      if (!$reason) {
        if (Approval::shouldMaskTitle($oDocument, $config)) {
          $oDocument->add('title', '비밀글입니다.');
        }
        continue;
      }
      if ($config->list_mode === 'hide') {
        unset($output->data[$key]);
        $output->total_count = max(0, (int)$output->total_count - 1);
      } elseif ($config->list_mode === 'show') {
        // 제목과 썸네일은 그대로 두고 본문 요약만 비운다. (status는 건드리지 않아 썸네일이 정상 출력되며, 썸네일 원본은 코어가 DB에서 직접 읽는다)
        $oDocument->add('content', '');
      } else {
        $oDocument->add('title', $reason === 'level' ? '열람 권한이 없는 글입니다.' : '회원 전용 글입니다.');
        $oDocument->add('content', '');
        // 비공개 상태로 바꿔 isAccessible()이 거짓이 되게 한다. (코어 getThumbnail()이 즉시 종료되어 썸네일이 나오지 않음, 메모리상 값이며 DB는 변경되지 않음)
        $oDocument->add('status', 'OTHER');
      }
    }
  }

  /**
   * document.getDocumentList (before) - 승인 권한자(관리자·게시판 관리자)의 게시판 목록에 비공개(승인 대기) 글도 포함시킨다.
   * 저장 상태 설정을 '비밀글'로 바꾼 뒤에도 이전에 비공개로 저장된 승인 대기 글이 관리자 목록에서 사라지지 않게 상태 설정과 관계없이 적용한다.
   * 코어 게시판 목록은 공개글·비밀글만 조회하므로, 이 처리가 없으면 승인 대기 글이 관리자에게도 목록에 보이지 않는다.
   *
   * @param object $obj
   * @return void
   */
  public function beforeGetDocumentList($obj) {
    if (isset($obj->statusList) || !in_array((string)\Context::get('act'), ['', 'dispBoardContent'], true)) {
      return;
    }
    $config = Config::getConfig();
    if (Approval::isApprover($obj->module_srl ?? 0, $config)) {
      $obj->statusList = ['PUBLIC', 'SECRET', 'PRIVATE'];
    }
  }

  /**
   * moduleObject.proc (after) - 글 보기 화면에서 권한 없는 방문자에게 비밀글 제목을 가린다. (게시글 승인)
   * 승인 권한자가 승인 대기(비공개) 글을 보면 본문 위에 승인 버튼을 넣는다. (스킨 수정 없이 동작, 메모리상 값)
   *
   * @param \ModuleObject $obj
   * @return void
   */
  public function afterProc($obj) {
    if ($obj->act !== 'dispBoardContent') {
      return;
    }
    $oDocument = \Context::get('oDocument');
    if (!($oDocument instanceof \DocumentItem) || !$oDocument->isExists()) {
      return;
    }
    $config = Config::getConfig();
    if (Approval::shouldMaskTitle($oDocument, $config)) {
      $oDocument->add('title', '비밀글입니다.');
    }
    if ($oDocument->get('status') !== 'PRIVATE' || !Approval::isApprover($oDocument->get('module_srl'), $config)) {
      return;
    }

    $btn = 'display:inline-block;padding:6px 14px;border:0;border-radius:4px;color:#fff;font-size:13px;cursor:pointer;';
    $bar = '<div class="mo-approve-bar" style="margin:0 0 16px;padding:12px 14px;border:1px solid rgba(230,150,30,.5);background:rgba(255,190,60,.12);border-radius:6px;font-size:13px;">'
      . '<form action="' . \RX_BASEURL . '" method="post" style="margin:0;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
      . '<input type="hidden" name="module" value="member_only" />'
      . '<input type="hidden" name="act" value="procMember_onlyApproveDocument" />'
      . '<input type="hidden" name="document_srl" value="' . (int)$oDocument->document_srl . '" />'
      . '<input type="hidden" name="_rx_csrf_token" value="' . escape((string)Session::getGenericToken()) . '" />'
      . '<strong style="margin-right:auto;">승인 대기 중인 글입니다. 관리자에게만 보입니다.</strong>'
      . '<button type="submit" name="target_status" value="PUBLIC" style="' . $btn . 'background:#2f80ed;">공개로 승인</button>'
      . '<button type="submit" name="target_status" value="SECRET" style="' . $btn . 'background:#6b7280;">비밀글로 승인</button>'
      . '</form></div>';
    $oDocument->add('content', $bar . $oDocument->get('content'));
  }

  /**
   * document.insertDocument (before) - 승인 대상 사용자의 새 글을 설정한 상태(비밀글/비공개)로 저장한다. 임시저장 글은 그대로 둔다.
   *
   * @param object $obj
   * @return void
   */
  public function beforeInsertDocument($obj) {
    if (($obj->status ?? '') === 'TEMP') {
      return;
    }
    $config = Config::getConfig();
    if (Approval::isTarget($obj->module_srl ?? 0, $config)) {
      $obj->status = $config->approval_status;
    }
  }

  /**
   * document.updateDocument (before) - 승인 대상 사용자가 글을 수정할 때 원래 상태를 유지시킨다.
   * 임시저장 글을 처음 등록하는 경우에는 설정한 상태(비밀글/비공개)를 적용한다.
   *
   * @param object $obj
   * @return void
   */
  public function beforeUpdateDocument($obj) {
    $config = Config::getConfig();
    if (!Approval::isTarget($obj->module_srl ?? 0, $config)) {
      return;
    }
    $source = \DocumentModel::getDocument((int)($obj->document_srl ?? 0));
    if (!$source->isExists()) {
      return;
    }
    if ($source->get('status') !== 'TEMP') {
      $obj->status = $source->get('status');
    } elseif (($obj->status ?? '') !== 'TEMP') {
      $obj->status = $config->approval_status;
    }
  }
}
