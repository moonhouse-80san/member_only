<?php

namespace Rhymix\Modules\Member_Only\Controllers;

use Rhymix\Framework\Exceptions\InvalidRequest;
use Rhymix\Framework\Exceptions\NotPermitted;
use Rhymix\Framework\Exceptions\QueryError;
use Rhymix\Framework\Exceptions\TargetNotFound;
use Rhymix\Modules\Member_Only\Models\Approval;
use Rhymix\Modules\Member_Only\Models\Config;

/**
 * MemberOnly approve controller. 승인 대기(비공개) 글을 공개 또는 비밀글로 승인한다. (게시글 승인)
 */
class Approve extends Base {

  /**
   * 승인 권한자(관리자·게시판 관리자)만 실행할 수 있다. CSRF는 프레임워크가 검사한다.
   */
  public function procMember_onlyApproveDocument() {
    $documentSrl = (int)\Context::get('document_srl');
    $oDocument = \DocumentModel::getDocument($documentSrl);
    if (!$documentSrl || !$oDocument->isExists()) {
      throw new TargetNotFound('msg_not_founded');
    }
    if (!Approval::isApprover($oDocument->get('module_srl'), Config::getConfig())) {
      throw new NotPermitted('msg_not_permitted');
    }
    if ($oDocument->get('status') !== 'PRIVATE') {
      throw new InvalidRequest('승인 대기 중인 글이 아닙니다.');
    }

    $output = executeQuery('document.updateDocumentStatus', [
      'document_srl' => $documentSrl,
      'status' => \Context::get('target_status') === 'SECRET' ? 'SECRET' : 'PUBLIC',
    ]);
    if (!$output->toBool()) {
      throw new QueryError($output->getMessage());
    }
    \DocumentController::clearDocumentCache($documentSrl);

    $moduleInfo = \ModuleModel::getModuleInfoByModuleSrl((int)$oDocument->get('module_srl'));
    $this->setRedirectUrl(getNotEncodedUrl('', 'mid', $moduleInfo->mid, 'document_srl', $documentSrl));
  }
}
